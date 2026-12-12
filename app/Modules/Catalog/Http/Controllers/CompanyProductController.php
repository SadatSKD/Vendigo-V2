<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Contracts\View\View;

/** M4-1 Product catalog and slot setup · owner: Member 4 · Sadman. Read-only list built; create, edit and hide are still to build. */
class CompanyProductController extends Controller
{
    public function index(): View
    {
        return view('modules.catalog.company-products-index', [
            'products' => Product::withSum(['sales as units_30d' => fn ($q) => $q->where('sold_at', '>=', now()->subDays(29)->startOfDay())], 'quantity')
                ->withCount('slots')->orderBy('name')->get(),
        ]);
    }
}
