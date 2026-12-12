<?php

namespace App\Models;

use App\Enums\NoticeStatus;
use App\Support\BelongsToReplenisher;
use Database\Factories\RestockNoticeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The "Notice" button (or an automatic low-stock trigger). */
class RestockNotice extends Model
{
    /** @use HasFactory<RestockNoticeFactory> */
    use BelongsToReplenisher, HasFactory;

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'open'];

    protected function casts(): array
    {
        return ['status' => NoticeStatus::class];
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function replenisher(): BelongsTo
    {
        return $this->belongsTo(Replenisher::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(RestockTask::class, 'notice_id');
    }
}
