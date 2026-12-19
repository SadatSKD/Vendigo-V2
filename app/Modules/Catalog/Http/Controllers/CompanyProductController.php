<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Modules\Catalog\Services\CatalogNotifier;
use App\Modules\Catalog\Services\CloudinaryUploader;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * M4-1 Product catalog (company side): create, edit, price, hide and show again.
 * Every change is audited and broadcast, so the finder, the map, the simulator and open pages update without a reload.
 */
class CompanyProductController extends Controller
{
    public function __construct(private CatalogNotifier $notifier, private AuditLogger $audit, private CloudinaryUploader $uploader) {}

    public function index(): View
    {
        return view('modules.catalog.company-products-index', [
            'products' => Product::withSum(['sales as units_30d' => fn ($q) => $q->where('sold_at', '>=', now()->subDays(29)->startOfDay())], 'quantity')
                ->withCount('slots')->withSum('slots as units_in_stock', 'current_qty')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $data = $request->validateWithBag('product_new', $this->rules($request));
        $data = $this->withPhoto($request, $data, 'product_new');
        $product = Product::create($data + ['is_active' => true]); // distributor_id is filled from the logged-in company

        $this->audit->log('product.created', $product, ['name' => $product->name, 'price' => (string) $product->unit_price]);
        $this->notifier->productChanged($product);

        return redirect()->route('company.products.index')->with('status', "{$product->name} added.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $bag = 'product_'.$product->id;
        $data = $request->validateWithBag($bag, $this->rules($request, $product) + ['is_active' => ['required', 'boolean'], 'confirm_hide' => ['nullable', 'boolean']]);
        $active = (bool) $data['is_active'];

        // Hiding a product that is still in machines: the machines keep the stock but it can no longer be bought.
        if ($product->is_active && ! $active && ! ($data['confirm_hide'] ?? false)) {
            $units = (int) $product->slots()->sum('current_qty');
            if ($units > 0) {
                throw ValidationException::withMessages([
                    'is_active' => "{$units} units are still in {$product->slots()->where('current_qty', '>', 0)->count()} slot(s). Customers will not be able to buy them once it is discontinued. Tick \"Discontinue anyway\" to confirm.",
                ])->errorBag($bag);
            }
        }

        $data = $this->withPhoto($request, $data, $bag);
        $before = $product->only(['name', 'unit_price', 'is_active']);
        $product->fill(collect($data)->except(['confirm_hide'])->all());
        $product->save();

        $this->audit->log('product.updated', $product, ['before' => $before, 'after' => $product->only(['name', 'unit_price', 'is_active'])]);
        $this->notifier->productChanged($product);

        return redirect()->route('company.products.index')->with('status', "{$product->name} saved.");
    }

    /** Uploads the optional photo to Cloudinary and puts its id in the data; no file means the old photo stays. */
    private function withPhoto(Request $request, array $data, string $bag): array
    {
        unset($data['image']);
        if (! $request->hasFile('image')) {
            return $data;
        }

        try {
            $data['image_path'] = $this->uploader->upload($request->file('image'));
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['image' => $this->uploader->configured() ? 'The photo could not be uploaded. Try again.' : 'Photo upload is not set up yet (Cloudinary keys missing).'])->errorBag($bag);
        }

        return $data;
    }

    /** @return array<string, array<int, mixed>> */
    private function rules(Request $request, ?Product $product = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string', 'max:60'],
            'sku' => ['nullable', 'string', 'max:60', Rule::unique('products', 'sku')->where('distributor_id', $request->user()->companyId())->ignore($product?->id)],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ];
    }
}
