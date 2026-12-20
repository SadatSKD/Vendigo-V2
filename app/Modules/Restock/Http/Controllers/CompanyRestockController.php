<?php

namespace App\Modules\Restock\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\RestockNotice;
use App\Models\RestockTask;
use Illuminate\Contracts\View\View;

/** M3-2 Restock tasks and operator mobile page · owner: Member 3 · Sadat. Lists built; creating and assigning tasks is still to build. */
class CompanyRestockController extends Controller
{
    public function index(): View
    {
        return view('modules.restock.company-restock-index', [
            'notices' => RestockNotice::with('machine:id,code,name')->where('status', '!=', 'closed')->latest()->get(),
            'tasks' => RestockTask::with(['machine:id,code,name', 'operator:id,name'])->withCount('items')->orderByRaw("field(status, 'in_progress', 'pending', 'completed', 'cancelled')")->latest('scheduled_for')->get(),
        ]);
    }
}
