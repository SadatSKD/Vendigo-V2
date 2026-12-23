<?php

namespace App\Modules\Applications\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\DistributorStatus;
use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\MachineApplication;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M2-1 Machine applications and company approvals · owner: Member 2 · Mehbub. Company approve/reject/suspend is built (AdminCompanyReviewController); machine-application decisions are still to build. */
class AdminApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', 'in:'.implode(',', array_column(ApplicationStatus::cases(), 'value'))]])['status'] ?? null;

        return view('modules.applications.admin-approvals-index', [
            'pendingCompanies' => Distributor::with('owner:id,name,email')->where('status', DistributorStatus::Pending->value)->oldest()->get(),
            'reviewedCompanies' => Distributor::with('owner:id,name')->whereIn('status', [DistributorStatus::Rejected->value, DistributorStatus::Suspended->value])->latest()->get(),
            'applications' => MachineApplication::with(['applicant:id,name,email', 'machine:id,code,name'])
                ->when($status, fn ($q, $s) => $q->where('status', $s))->latest()->get(),
            'statusOptions' => ApplicationStatus::options(),
            'selected' => $status,
        ]);
    }
}
