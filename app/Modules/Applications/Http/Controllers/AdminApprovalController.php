<?php

namespace App\Modules\Applications\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\ReplenisherStatus;
use App\Http\Controllers\Controller;
use App\Models\MachineApplication;
use App\Models\Replenisher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M2-1 Machine applications and company approvals · owner: Member 2 · Mehbub. Company approve/reject/suspend is built (AdminCompanyReviewController); machine-application decisions are still to build. */
class AdminApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', 'in:'.implode(',', array_column(ApplicationStatus::cases(), 'value'))]])['status'] ?? null;

        return view('modules.applications.admin-approvals-index', [
            'pendingCompanies' => Replenisher::with('owner:id,name,email')->where('status', ReplenisherStatus::Pending->value)->oldest()->get(),
            'reviewedCompanies' => Replenisher::with('owner:id,name')->whereIn('status', [ReplenisherStatus::Rejected->value, ReplenisherStatus::Suspended->value])->latest()->get(),
            'applications' => MachineApplication::with(['applicant:id,name,email', 'machine:id,code,name'])
                ->when($status, fn ($q, $s) => $q->where('status', $s))->latest()->get(),
            'statusOptions' => ApplicationStatus::options(),
            'selected' => $status,
        ]);
    }
}
