<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MachineLifecycle;
use App\Enums\SaleSource;
use App\Enums\StockSource;
use App\Events\SaleRecorded;
use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\Sale;
use App\Services\MachineStatusService;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Machine API v1 (SKELETON section 14). The purchase is the atomic, row-locked one the demo relies on.
 * Owners: purchase, show, heartbeat = skeleton; stock report = Member 1 (M1-2).
 */
class MachineApiController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function show(Request $request): JsonResponse
    {
        $machine = $request->attributes->get('machine')->load(['slots' => fn ($q) => $q->with('product:id,name,unit_price,is_active,image_path')->orderBy('slot_code')]);

        return response()->json(['data' => [
            'code' => $machine->code, 'name' => $machine->name, 'address' => $machine->address,
            'lifecycle' => $machine->lifecycle->value, 'status' => $machine->operational_status?->value,
            'slots' => $machine->slots->map(fn ($s) => [
                'slot_code' => $s->slot_code, 'capacity' => $s->capacity, 'quantity' => $s->current_qty,
                'product' => $s->product && $s->product->is_active ? [
                    'name' => $s->product->name, 'price' => (string) $s->product->unit_price, 'image' => $s->product->image_url,
                ] : null,
            ])->values(),
        ]]);
    }

    /**
     * One purchase = one or more slots, all or nothing (a cart). Either send `slot_code` (+ optional `quantity`),
     * or `items[][slot_code, quantity]`. Every slot is checked and locked before anything is written.
     */
    public function purchase(Request $request): JsonResponse
    {
        $data = $request->validate([
            'slot_code' => ['required_without:items', 'string', 'max:10'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'items' => ['required_without:slot_code', 'array', 'min:1', 'max:8'],
            'items.*.slot_code' => ['required', 'string', 'max:10', 'distinct'],
            'items.*.quantity' => ['sometimes', 'integer', 'min:1', 'max:10'],
        ]);
        $cart = collect($data['items'] ?? [['slot_code' => $data['slot_code'], 'quantity' => $data['quantity'] ?? 1]])
            ->map(fn ($i) => ['slot_code' => $i['slot_code'], 'quantity' => (int) ($i['quantity'] ?? 1)])->sortBy('slot_code')->values();
        $source = $request->attributes->get('machine_auth') === 'token' ? SaleSource::Machine : SaleSource::Simulator;
        $code = $request->attributes->get('machine')->code;

        $result = DB::transaction(function () use ($code, $cart, $source) {
            $machine = Machine::withoutTenancy()->where('code', $code)->lockForUpdate()->firstOrFail();

            if ($machine->lifecycle !== MachineLifecycle::Active) {
                return $this->error('machine_unavailable', 'This machine is not in service.', 423);
            }

            $lines = [];
            foreach ($cart as $line) {
                $slot = $machine->slots()->where('slot_code', $line['slot_code'])->lockForUpdate()->with('product')->first();

                if (! $slot || ! $slot->product?->is_active) {
                    return $this->error('slot_not_found', "Slot {$line['slot_code']} does not exist or has no product.", 404);
                }
                if ($slot->current_qty < $line['quantity']) {
                    return $this->error('out_of_stock', "{$slot->product->name} is sold out.", 409);
                }
                $lines[] = [$slot, $line['quantity']];
            }

            $done = [];
            foreach ($lines as [$slot, $quantity]) {
                $this->stock->adjust($slot, -$quantity, StockSource::Sale);

                $sale = Sale::create([
                    'machine_id' => $machine->id, 'machine_slot_id' => $slot->id, 'product_id' => $slot->product_id,
                    'distributor_id' => $machine->distributor_id, 'quantity' => $quantity,
                    'unit_price' => $slot->product->unit_price, 'total' => $slot->product->unit_price * $quantity,
                    'source' => $source, 'sold_at' => now(),
                ]);
                $done[] = ['sale' => $sale, 'slot' => $slot->slot_code, 'product' => $slot->product->name, 'remaining' => $slot->current_qty];
            }

            Machine::withoutTenancy()->whereKey($machine->id)->update(['last_reported_at' => now()]);

            return $done;
        });

        if ($result instanceof JsonResponse) {
            return $result;
        }

        foreach ($result as $row) {
            event(new SaleRecorded($row['sale']));
        }

        return response()->json(['data' => [
            // First line at the top level keeps the single-item response shape.
            'sale_id' => $result[0]['sale']->id, 'remaining' => $result[0]['remaining'],
            'total' => number_format(collect($result)->sum(fn ($r) => (float) $r['sale']->total), 2, '.', ''),
            'items' => collect($result)->map(fn ($r) => [
                'sale_id' => $r['sale']->id, 'slot_code' => $r['slot'], 'product' => $r['product'], 'quantity' => $r['sale']->quantity,
                'total' => (string) $r['sale']->total, 'remaining' => $r['remaining'],
            ])->all(),
        ]], 201);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $machine = $request->attributes->get('machine');
        Machine::withoutTenancy()->whereKey($machine->id)->update(['last_reported_at' => now()]);
        app(MachineStatusService::class)->refresh($machine->refresh());

        return response()->json(['data' => ['ok' => true, 'at' => now()->toIso8601String()]]);
    }

    /** M1-2 builds this: absolute stock report that also counts as a heartbeat. */
    public function stock(Request $request): JsonResponse
    {
        return $this->error('not_implemented', 'Stock reporting is built in feature M1-2.', 501);
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['error' => ['code' => $code, 'message' => $message]], $status);
    }
}
