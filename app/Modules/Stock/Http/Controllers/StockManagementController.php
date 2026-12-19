<?php

namespace App\Modules\Stock\Http\Controllers;

use App\Enums\StockSource;
use App\Exceptions\StockOutOfRange;
use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\StockEntry;
use App\Modules\Stock\Http\Requests\UpdateStockRequest;
use App\Services\AuditLogger;
use App\Services\SettingsService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockManagementController extends Controller
{
    private function area(Request $request): string
    {
        return $request->user()->isAdmin() ? 'admin' : ($request->user()->isOperator() ? 'operator' : 'company');
    }

    private function machines(Request $request)
    {
        $query = Machine::query();
        if ($request->user()->isOperator()) {
            $query->where('assigned_operator_id', $request->user()->id);
        }
        return $query;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Machine::class);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $machines = $this->machines($request)->when($filters['q'] ?? null, function ($q, $term) {
            $q->where(fn ($q) => $q->where('code', 'like', '%'.$term.'%')->orWhere('name', 'like', '%'.$term.'%'));
        })->with('slots:id,machine_id,slot_code,current_qty,capacity')->withCount('slots')->orderBy('code')->paginate(20)->withQueryString();
        return view('modules.stock.management-index', ['machines' => $machines, 'area' => $this->area($request)]);
    }

    public function show(Request $request, Machine $machine, SettingsService $settings)
    {
        $this->authorize('view', $machine);
        $filters = $request->validate([
            'slot' => ['nullable', 'string', 'max:10'], 'product' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'in:manual,api,restock,sale'],
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ]);
        $slots = $machine->slots()->with('product')->get();
        $entries = $machine->stockEntries()->with(['slot.product', 'recorder'])
            ->when($filters['slot'] ?? null, fn ($q, $slot) => $q->whereHas('slot', fn ($s) => $s->where('slot_code', $slot)))
            ->when($filters['product'] ?? null, fn ($q, $product) => $q->whereHas('slot.product', fn ($p) => $p->where('name', 'like', '%'.$product.'%')))
            ->when($filters['source'] ?? null, fn ($q, $source) => $q->where('source', $source))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('recorded_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('recorded_at', '<=', $date))
            ->orderByDesc('recorded_at')->orderByDesc('id')->paginate(20)->withQueryString();
        $thresholds = $slots->mapWithKeys(fn ($slot) => [$slot->id => $settings->lowStockThreshold($slot, $machine)]);
        return view('modules.stock.management-show', compact('machine', 'slots', 'entries', 'thresholds') + ['area' => $this->area($request)]);
    }

    public function update(UpdateStockRequest $request, Machine $machine, StockService $stock, AuditLogger $audit)
    {
        $this->authorize('view', $machine);
        $data = $request->validated();
        try {
            DB::transaction(function () use ($machine, $request, $data, $stock, $audit) {
                $locked = Machine::query()->whereKey($machine->id)->lockForUpdate()->firstOrFail();
                $this->authorize('view', $locked);
                $slot = $locked->slots()->where('slot_code', $data['slot_code'])->firstOrFail();
                abort_unless($slot->product_id !== null, 422, 'Configure a product for this slot first.');
                $entry = $stock->setQuantity($slot, (int) $data['quantity'], StockSource::Manual, $request->user());
                $audit->log('stock.set', $locked, ['slot' => $slot->slot_code, 'before' => $entry->qty_before, 'after' => $entry->qty_after]);
            });
        } catch (StockOutOfRange $e) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be between zero and slot capacity.']);
        }
        return redirect()->route($this->area($request).'.stock.show', $machine)->with('status', 'Stock updated successfully.');
    }
}
