<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Modules\Catalog\Services\CatalogNotifier;
use App\Services\AuditLogger;
use App\Services\MachineStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * M4-1 Slot setup: which product sits in which slot of a machine, and how many it holds.
 * Rules: slot codes are unique per machine; capacity can never drop below the units inside; a slot that still holds
 * units keeps its product (empty it in Stock first); only active products of the machine's own company can be assigned.
 * `current_qty` is never written here, only StockService changes quantities.
 */
class CompanySlotController extends Controller
{
    public function __construct(private CatalogNotifier $notifier, private AuditLogger $audit, private MachineStatusService $status) {}

    public function index(Machine $machine): View
    {
        $this->authorize('view', $machine); // tenancy: another company's machine is a 404 (scope) or 403 (policy)

        return view('modules.catalog.company-slots-index', [
            'machine' => $machine,
            'slots' => $machine->slots()->with('product')->orderBy('slot_code')->get(),
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'unit_price', 'category']),
        ]);
    }

    public function store(Request $request, Machine $machine): RedirectResponse
    {
        $this->authorize('manage', $machine);
        $request->merge(['slot_code' => strtoupper(trim((string) $request->input('slot_code')))]);

        $data = $request->validateWithBag('slot_new', [
            'slot_code' => ['required', 'regex:/^[A-Z]{1,2}[0-9]{1,2}$/', Rule::unique('machine_slots', 'slot_code')->where('machine_id', $machine->id)],
            'product_id' => $this->productRule($machine),
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'lte:capacity'],
        ], ['slot_code.regex' => 'Use a code like A1, B2 or AB12.', 'slot_code.unique' => 'This machine already has that slot.']);

        $slot = $machine->slots()->create($data);

        $this->audit->log('slot.created', $slot, ['machine' => $machine->code, 'slot' => $slot->slot_code, 'capacity' => $slot->capacity]);
        $this->finish($machine);

        return back()->with('status', "Slot {$slot->slot_code} added.");
    }

    public function update(Request $request, Machine $machine, MachineSlot $slot): RedirectResponse
    {
        $this->authorize('manage', $machine);
        abort_unless($slot->machine_id === $machine->id, 404);

        $bag = 'slot_'.$slot->id;
        $data = $request->validateWithBag($bag, [
            'product_id' => $this->productRule($machine),
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'lte:capacity'],
        ]);

        $errors = [];
        if ($data['capacity'] < $slot->current_qty) {
            $errors['capacity'] = "Capacity cannot be below the {$slot->current_qty} units now in this slot.";
        }
        if (($data['product_id'] ?? null) != $slot->product_id && $slot->current_qty > 0) {
            $errors['product_id'] = "This slot still holds {$slot->current_qty} units of {$slot->product?->name}. Set its stock to 0 under Stock first, then change the product.";
        }
        if ($errors) {
            throw ValidationException::withMessages($errors)->errorBag($bag);
        }

        $before = $slot->only(['product_id', 'capacity', 'low_stock_threshold']);
        $slot->update($data);

        $this->audit->log('slot.updated', $slot, ['machine' => $machine->code, 'slot' => $slot->slot_code, 'before' => $before, 'after' => $slot->only(['product_id', 'capacity', 'low_stock_threshold'])]);
        $this->finish($machine);

        return back()->with('status', "Slot {$slot->slot_code} saved.");
    }

    /** The machine's status can change with a new capacity or threshold; then tell everyone watching. */
    private function finish(Machine $machine): void
    {
        $this->status->refresh($machine->refresh());
        $this->notifier->slotsChanged($machine->refresh());
    }

    /** Only an active product of the machine's own company. */
    private function productRule(Machine $machine): array
    {
        return ['nullable', 'integer', Rule::exists('products', 'id')->where('distributor_id', $machine->distributor_id)->where('is_active', true)];
    }
}
