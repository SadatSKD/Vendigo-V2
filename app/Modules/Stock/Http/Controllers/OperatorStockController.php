<?php

namespace App\Modules\Stock\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use Illuminate\Contracts\View\View;

/** M1-2 Stock entry (API and manual) · owner: Member 1 · Eeshan. Read-only levels built; the manual entry form (StockService::set) is still to build. */
class OperatorStockController extends Controller
{
    public function index(): View
    {
        return view('modules.stock.operator-stock-index', [
            'machines' => Machine::with(['slots' => fn ($q) => $q->with('product:id,name')->orderBy('slot_code')])->where('assigned_operator_id', auth()->id())->orderBy('code')->get(),
            'threshold' => (int) config('vendigo.defaults.low_stock_threshold', 3),
        ]);
    }
}
