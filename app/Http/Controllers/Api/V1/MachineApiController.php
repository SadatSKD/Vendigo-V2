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
                    'name' => $s->product->name, 'price' => (string) $s->product->unit_price, 'image' => $s->product->image_path,
                ] : null,
            ])->values(),
        ]]);
    }

    public function purchase(Request $request): JsonResponse
    {
        $data = $request->validate(['slot_code' => ['required', 'string', 'max:10'], 'quantity' => ['sometimes', 'integer', 'min:1', 'max:10']]);
        $quantity = $data['quantity'] ?? 1;
        $source = $request->attributes->get('machine_auth') === 'token' ? SaleSource::Machine : SaleSource::Simulator;
        $code = $request->attributes->get('machine')->code;

        $result = DB::transaction(function () use ($code, $data, $quantity, $source) {
            $machine = Machine::withoutTenancy()->where('code', $code)->lockForUpdate()->firstOrFail();

            if ($machine->lifecycle !== MachineLifecycle::Active) {
                return $this->error('machine_unavailable', 'This machine is not in service.', 423);
            }

            $slot = $machine->slots()->where('slot_code', $data['slot_code'])->lockForUpdate()->with('product')->first();

            if (! $slot || ! $slot->product?->is_active) {
                return $this->error('slot_not_found', 'That slot does not exist or has no product.', 404);
            }

            if ($slot->current_qty < $quantity) {
                return $this->error('out_of_stock', "{$slot->product->name} is sold out.", 409);
            }

            $this->stock->adjust($slot, -$quantity, StockSource::Sale);

            $sale = Sale::create([
                'machine_id' => $machine->id, 'machine_slot_id' => $slot->id, 'product_id' => $slot->product_id,
                'replenisher_id' => $machine->replenisher_id, 'quantity' => $quantity,
                'unit_price' => $slot->product->unit_price, 'total' => $slot->product->unit_price * $quantity,
                'source' => $source, 'sold_at' => now(),
            ]);

            Machine::withoutTenancy()->whereKey($machine->id)->update(['last_reported_at' => now()]);

            return ['sale' => $sale, 'remaining' => $slot->current_qty];
        });

        if ($result instanceof JsonResponse) {
            return $result;
        }

        event(new SaleRecorded($result['sale']));

        return response()->json(['data' => ['sale_id' => $result['sale']->id, 'remaining' => $result['remaining'], 'total' => (string) $result['sale']->total]], 201);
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
