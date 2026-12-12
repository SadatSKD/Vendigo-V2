<?php

namespace App\Modules\Company\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Contracts\View\View;

/** M1-4 Company and operator management · owner: Member 1 · Eeshan. List built; inviting, resending and deactivating operators are still to build (see App\Services\OperatorInvitation). */
class CompanyOperatorController extends Controller
{
    public function index(): View
    {
        $cid = auth()->user()->companyId();

        return view('modules.company.company-operators-index', [
            'operators' => User::where('replenisher_id', $cid)->where('role', 'operator')
                ->withCount(['assignedMachines as machines_count'])->orderBy('name')->get(),
            'machines' => Machine::where('replenisher_id', $cid)->whereNotNull('assigned_operator_id')->orderBy('code')->get(['code', 'assigned_operator_id'])->groupBy('assigned_operator_id'),
        ]);
    }
}
