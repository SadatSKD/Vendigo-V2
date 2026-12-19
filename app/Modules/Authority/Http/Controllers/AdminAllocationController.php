<?php

namespace App\Modules\Authority\Http\Controllers;

use App\Enums\AllocationStatus;
use App\Http\Controllers\Controller;
use App\Models\MachineAllocation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M2-4 Machine authority and renewals (admin side) · owner: Member 2 · Mehbub. Read-only list; renew, suspend and reinstate are still to build. */
class AdminAllocationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', 'in:'.implode(',', array_column(AllocationStatus::cases(), 'value'))]])['status'] ?? null;

        $allocations = MachineAllocation::withoutTenancy()->with(['machine:id,code,name', 'distributor:id,company_name,brand'])
            ->when($status, fn ($q, $s) => $q->where('status', $s))->orderBy('valid_until')->get();

        return view('modules.authority.admin-allocations-index', ['allocations' => $allocations, 'statusOptions' => AllocationStatus::options()]);
    }
}
