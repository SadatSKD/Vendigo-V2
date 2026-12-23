<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StockSource;
use App\Exceptions\StockOutOfRange;
use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Services\AuditLogger;
use App\Services\MachineStatusService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MachineStockReportController extends Controller
{
    public function __invoke(Request $request, StockService $stock, MachineStatusService $status, AuditLogger $audit)
    {
        $data = $request->validate(['slots' => ['required', 'array', 'min:1', 'max:100'], 'slots.*' => ['required', 'array:slot_code,quantity'], 'slots.*.slot_code' => ['required', 'string', 'max:10', 'distinct:ignore_case'], 'slots.*.quantity' => ['required', 'integer', 'min:0', 'max:65535']]);
        $machineId = $request->attributes->get('machine')->id;
        try {
            $result = DB::transaction(function () use ($machineId, $data, $stock, $status, $audit) {
                $machine = Machine::withoutTenancy()->whereKey($machineId)->lockForUpdate()->firstOrFail();
                abort_unless($machine->isSelling(), 423, 'This machine is not in service.');
                $slots = $machine->slots()->lockForUpdate()->get()->keyBy('slot_code');
                // Validate the entire report before any writes.
                foreach ($data['slots'] as $i => $row) {
                    $slot = $slots->get($row['slot_code']);
                    if (! $slot || ! $slot->product_id || $row['quantity'] > $slot->capacity) {
                        throw ValidationException::withMessages(["slots.$i.quantity" => 'Unknown or empty slot, or quantity exceeds capacity.']);
                    }
                }
                $machine->forceFill(['last_reported_at' => now()])->save();
                $entries = [];
                foreach ($data['slots'] as $row) {
                    $slot = $slots->get($row['slot_code']);
                    $entry = $stock->setQuantity($slot, (int) $row['quantity'], StockSource::Api);
                    $entries[] = ['slot_code' => $slot->slot_code, 'quantity' => $entry->qty_after];
                }
                $status->refresh($machine->refresh());
                $audit->log('stock.reported', $machine, ['slots' => $entries]);

                return ['code' => $machine->code, 'slots' => $entries, 'reported_at' => $machine->last_reported_at->toIso8601String()];
            });
        } catch (StockOutOfRange $e) {
            throw ValidationException::withMessages(['slots' => 'Stock quantity exceeds slot capacity.']);
        }

        return response()->json(['data' => $result]);
    }
}
