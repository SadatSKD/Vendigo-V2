<?php

namespace App\Modules\Faults\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Fault;
use Illuminate\Contracts\View\View;

/** M1-3 "My fault reports" (signed-in public users) · owner: Member 1 · Eeshan. Only the faults this user reported. */
class AccountFaultController extends Controller
{
    public function index(): View
    {
        return view('modules.faults.account-faults-index', [
            'faults' => Fault::withoutTenancy()->with('machine:id,code,name')
                ->where('reported_by', auth()->id())->latest()->paginate(15),
        ]);
    }
}
