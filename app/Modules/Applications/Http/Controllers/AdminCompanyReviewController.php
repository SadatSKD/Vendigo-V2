<?php

namespace App\Modules\Applications\Http\Controllers;

use App\Enums\ReplenisherStatus;
use App\Http\Controllers\Controller;
use App\Models\Replenisher;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Vendigo reviews a company: approve, reject (reason required), suspend (reason required), reinstate.
 * Allowed moves: pending → approved|rejected · rejected → approved · approved → suspended · suspended → approved.
 * Owner: Member 2 · Mehbub (M2-1). The decision is audited and the company owner is notified.
 */
class AdminCompanyReviewController extends Controller
{
    private const MOVES = [
        'approve' => [[ReplenisherStatus::Pending, ReplenisherStatus::Rejected, ReplenisherStatus::Suspended], ReplenisherStatus::Approved, 'approved'],
        'reject' => [[ReplenisherStatus::Pending], ReplenisherStatus::Rejected, 'rejected'],
        'suspend' => [[ReplenisherStatus::Approved], ReplenisherStatus::Suspended, 'suspended'],
    ];

    public function __invoke(Request $request, Replenisher $company, string $action, AuditLogger $audit, NotificationService $notify): RedirectResponse
    {
        $this->authorize('review', $company);
        abort_unless(isset(self::MOVES[$action]), 404);
        [$from, $to, $word] = self::MOVES[$action];

        $data = $request->validate(['note' => [in_array($action, ['reject', 'suspend']) ? 'required' : 'nullable', 'string', 'max:500']]);

        $previousStatus = $company->status;
        if (! in_array($company->status, $from, true)) {
            throw ValidationException::withMessages(['note' => "A {$company->status->value} company cannot be {$word}."]);
        }

        $company->forceFill([
            'status' => $to, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'review_note' => $data['note'] ?? null,
        ])->save();

        $audit->log($previousStatus === ReplenisherStatus::Suspended && $to === ReplenisherStatus::Approved ? 'company.reinstated' : "company.{$word}", $company, array_filter(['note' => $data['note'] ?? null, 'before_status' => $previousStatus->value, 'after_status' => $to->value]));

        $notify->send($company->owner, "company.{$word}", [
            'title' => match ($to) {
                ReplenisherStatus::Approved => 'Your company was approved',
                ReplenisherStatus::Rejected => 'Your company application was not approved',
                default => 'Your company was suspended',
            },
            'body' => $to === ReplenisherStatus::Approved ? 'You can now manage your machines on Vendigo.' : ($data['note'] ?? ''),
            'url' => '/company',
        ], email: true);

        return back()->with('success', "{$company->company_name} {$word}.");
    }
}
