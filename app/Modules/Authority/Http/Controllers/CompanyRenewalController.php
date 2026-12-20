<?php

namespace App\Modules\Authority\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\MachineAllocation;
use App\Services\SettingsService;
use Illuminate\Contracts\View\View;

/** M2-4 Machine authority and renewals · owner: Member 2 · Mehbub. List built; the renew-and-pay flow is still to build. */
class CompanyRenewalController extends Controller
{
    public function index(): View
    {
        return view('modules.authority.company-renewals-index', [
            'allocations' => MachineAllocation::with('machine:id,code,name')->orderBy('valid_until')->get(),
            'renewalFee' => (int) app(SettingsService::class)->get('renewal_fee', auth()->user()->companyId(), config('vendigo.defaults.renewal_fee')),
        ]);
    }
}
