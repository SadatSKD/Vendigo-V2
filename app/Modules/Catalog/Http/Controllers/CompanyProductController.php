<?php
namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CompanyProductController extends Controller
{
    public function index()
    {
        return view('modules.catalog.company-products-index', ['products' => Product::withSum(['sales as units_30d' => fn($q) => $q->where('sold_at', '>=', now()->subDays(29)->startOfDay())], 'quantity')->withCount('slots')->orderBy('name')->get()]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $data = $this->validated($request);
        if ($request->hasFile('image')) $data['image_path'] = 'storage/'.$request->file('image')->store('products', 'public');
        unset($data['image'], $data['confirm_stock_warning']);
        $product = Product::create($data);
        $audit->log('product.created', $product, ['after' => $product->only(['name','brand','category','sku','unit_price','is_active'])]);
        return back()->with('status', 'Product added.');
    }

    public function update(Request $request, Product $product, AuditLogger $audit)
    {
        $before = $product->only(['name','brand','category','sku','unit_price','is_active']);
        $data = $this->validated($request, $product);
        if (array_key_exists('is_active', $data) && !$data['is_active'] && $product->slots()->where('current_qty', '>', 0)->exists() && !$request->boolean('confirm_stock_warning')) {
            return back()->withErrors(['is_active' => 'This product has stock in one or more slots. Confirm deactivation to continue.'])->withInput();
        }
        if ($request->hasFile('image')) {
            if ($product->image_path && !str_starts_with($product->image_path, 'http') && !str_starts_with($product->image_path, 'cld:')) Storage::disk('public')->delete(str_starts_with($product->image_path, 'storage/') ? substr($product->image_path, 8) : $product->image_path);
            $data['image_path'] = 'storage/'.$request->file('image')->store('products', 'public');
        }
        unset($data['image'], $data['confirm_stock_warning']);
        $product->update($data);
        $audit->log('product.updated', $product, ['before' => $before, 'after' => $product->only(array_keys($before))]);
        return back()->with('status', 'Product updated. Current finder prices use the new price immediately.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'name' => ['required','string','max:150'], 'brand' => ['nullable','string','max:100'],
            'category' => ['nullable','string','max:80'], 'sku' => ['nullable','string','max:60', Rule::unique('products','sku')->where('replenisher_id', auth()->user()->companyId())->ignore($product?->id)],
            'unit_price' => ['required','numeric','min:0','max:99999999'], 'image' => ['nullable','image','max:4096'],
            'is_active' => ['sometimes','boolean'], 'confirm_stock_warning' => ['sometimes','boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
