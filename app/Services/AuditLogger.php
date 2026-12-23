<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Distributor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Append-only activity trail. Call it on every important action:
 *
 *   $audit->log('machine.updated', $machine, ['before' => $old, 'after' => $new]);
 *
 * Action names are dotted: {thing}.{verb} (product.created, application.approved, stock.set ...).
 * Company and actor are filled in automatically. Member 4 builds the screens that read this.
 */
class AuditLogger
{
    public function log(string $action, ?Model $subject = null, array $meta = []): AuditLog
    {
        $user = Auth::user();
        $companyId = ($subject instanceof Distributor ? $subject->id : $subject?->getAttribute('distributor_id')) ?? $user?->companyId();

        return AuditLog::create([
            'user_id' => $user?->id,
            'distributor_id' => $companyId,
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'meta' => $meta ?: null,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
            'user_agent' => app()->runningInConsole() ? null : mb_substr((string) request()->userAgent(), 0, 255),
        ]);
    }
}
