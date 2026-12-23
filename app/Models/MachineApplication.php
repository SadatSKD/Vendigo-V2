<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Services\AuditLogger;
use Database\Factories\MachineApplicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** One application = one requested machine (unique per applicant + machine). */
class MachineApplication extends Model
{
    /** @use HasFactory<MachineApplicationFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'submitted'];

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (self $application) {
            $changes = $application->getChanges();
            if (array_key_exists('status', $changes)) {
                app(AuditLogger::class)->log('application.decision', $application, ['before' => ['status' => $application->getOriginal('status')], 'after' => ['status' => $changes['status']], 'reviewed_by' => $application->reviewed_by]);
            }
        });
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_user_id');
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function allocation(): HasOne
    {
        return $this->hasOne(MachineAllocation::class, 'application_id');
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }
}
