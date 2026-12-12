<?php

namespace App\Modules\Replenishments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Replenishment;
use Illuminate\Contracts\View\View;

/** M4-2 Replenishment history · owner: Member 4 · Sadman. List built; per-visit detail and filters are still to build. */
class CompanyReplenishmentController extends Controller
{
    public function index(): View
    {
        return view('modules.replenishments.company-replenishments-index', [
            'visits' => Replenishment::with(['machine:id,code,name', 'operator:id,name'])->withCount('items')->withSum('items as units_added', 'qty_added')->latest('performed_at')->paginate(15),
        ]);
    }
}
