<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Replenisher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M4-1 Product catalog (admin side) · owner: Member 4 · Sadman. Read-only list; the company-side product editor is still to build. */
class AdminCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'company' => ['nullable', 'integer'], 'category' => ['nullable', 'string', 'max:40']]);

        $products = Product::withoutTenancy()->with('replenisher:id,company_name,brand')
            ->withSum(['sales as units_30d' => fn ($q) => $q->where('sold_at', '>=', now()->subDays(29)->startOfDay())], 'quantity')
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where('name', 'like', "%{$t}%"))
            ->when($f['company'] ?? null, fn ($q, $c) => $q->where('replenisher_id', $c))
            ->when($f['category'] ?? null, fn ($q, $c) => $q->where('category', $c))
            ->orderBy('replenisher_id')->orderBy('name')->get();

        return view('modules.catalog.admin-catalog-index', [
            'products' => $products,
            'companyOptions' => Replenisher::orderBy('company_name')->pluck('company_name', 'id')->all(),
            'categoryOptions' => Product::withoutTenancy()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category', 'category')->all(),
        ]);
    }
}
