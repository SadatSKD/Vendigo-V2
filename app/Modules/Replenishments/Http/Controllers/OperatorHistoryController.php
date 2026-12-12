<?php

namespace App\Modules\Replenishments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Replenishment;
use Illuminate\Contracts\View\View;

/** M4-2 Replenishment history · owner: Member 4 · Sadman. List built; per-visit detail is still to build. */
class OperatorHistoryController extends Controller
{
    public function index(): View
    {
        return view('modules.replenishments.operator-history-index', [
            'visits' => Replenishment::with('machine:id,code,name')->withCount('items')->withSum('items as units_added', 'qty_added')
                ->where('operator_id', auth()->id())->latest('performed_at')->paginate(15),
        ]);
    }
}
