<?php

namespace App\Modules\Stock\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use Illuminate\Contracts\View\View;

/** M1-2 Stock entry (API and manual) · owner: Member 1 · Eeshan. Read-only stock levels built; manual entry and the stock API are still to build. */
class CompanyStockController extends Controller
{
    public function index(Machine $machine): View
    {
        $this->authorize('view', $machine); // tenancy: another company's machine is a 404 (scope) or 403 (policy)

        return view('modules.stock.company-stock-index', [
            'machine' => $machine,
            'slots' => $machine->slots()->with('product:id,name')->orderBy('slot_code')->get(),
            'entries' => $machine->stockEntries()->with(['slot:id,slot_code', 'recorder:id,name'])->latest('recorded_at')->limit(12)->get(),
            'threshold' => (int) config('vendigo.defaults.low_stock_threshold', 3),
        ]);
    }
}
