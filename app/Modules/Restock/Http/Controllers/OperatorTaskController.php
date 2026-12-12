<?php

namespace App\Modules\Restock\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\RestockTask;
use Illuminate\Contracts\View\View;

/** M3-2 Restock tasks and operator mobile page · owner: Member 3 · Sadat. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class OperatorTaskController extends Controller
{
    public function index(): View
    {
        return view('modules.restock.operator-tasks-index');
    }

    public function show(RestockTask $task): View
    {
        $this->authorize('view', $task); // operators only see tasks assigned to them

        return view('modules.restock.operator-tasks-show');
    }
}
