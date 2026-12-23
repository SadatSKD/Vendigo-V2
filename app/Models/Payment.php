<?php

namespace App\Models;

use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Services\AuditLogger;
use App\Support\BelongsToDistributor;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use BelongsToDistributor, HasFactory;

    /** Company is set explicitly (from the machine / payer), never from whoever is logged in. */
    public static function autoFillsDistributor(): bool
    {
        return false;
    }

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'pending', 'currency' => 'BDT', 'gateway' => 'sslcommerz'];

    protected function casts(): array
    {
        return [
            'kind' => PaymentKind::class,
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $payment) {
            app(AuditLogger::class)->log('payment.created', $payment, ['status' => $payment->status?->value, 'amount' => $payment->amount, 'kind' => $payment->kind?->value]);
        });
        static::updated(function (self $payment) {
            $changes = $payment->getChanges();
            if (array_key_exists('status', $changes)) {
                app(AuditLogger::class)->log('payment.status_changed', $payment, ['before' => ['status' => $payment->getOriginal('status')], 'after' => ['status' => $changes['status']]]);
            }
        });
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payer_user_id');
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    /** MachineApplication (application fee) or MachineAllocation (renewal fee). */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isPaid(): bool
    {
        return $this->status === PaymentStatus::Paid;
    }
}
