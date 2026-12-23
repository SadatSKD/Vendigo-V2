<?php

namespace App\Modules\Finder\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Services\MachineSummary;
use Illuminate\Contracts\View\View;

/** M3-1 Public machine finder · owner: Member 3 · Sadat. */
class FinderController extends Controller
{
    public function index(): View
    {
        return view('modules.finder.finder-index', ['simulatorUrl' => config('vendigo.simulator.url')]);
    }

    /** Machine details page: where it is, how to get there, what it sells (and, for owners, stock and sales). */
    public function show(string $code, MachineSummary $summary): View
    {
        $machine = Machine::visibleOnMap()
            ->with(['distributor:id,company_name,brand,logo_path', 'slots' => fn ($q) => $q->whereNotNull('product_id')->with('product:id,name,unit_price,is_active,image_path')])
            ->where('code', $code)
            ->firstOrFail();

        $products = $machine->slots
            ->filter(fn ($s) => $s->product?->is_active)
            ->groupBy('product_id')
            ->map(fn ($slots) => [
                'name' => $slots->first()->product->name,
                'image' => $slots->first()->product->image_url,
                'price' => (float) $slots->first()->product->unit_price,
                'in_stock' => $slots->sum('current_qty') > 0,
            ])->values();

        return view('modules.finder.finder-show', [
            'machine' => $machine,
            'operator' => $machine->distributor?->brand ?: $machine->distributor?->company_name,
            'products' => $products,
            'private' => $summary->canView(auth()->user(), $machine) ? $summary->for($machine) : null,
        ]);
    }
}
