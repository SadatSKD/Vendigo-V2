<?php

namespace App\Events;

use App\Models\Sale;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A sale happened. Private: the owning company and the admin. Fired by the purchase API and sales entry. */
class SaleRecorded implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(public Sale $sale) {}

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('admin')];

        if ($this->sale->replenisher_id) {
            $channels[] = new PrivateChannel("replenisher.{$this->sale->replenisher_id}");
        }

        return $channels;
    }

    public function broadcastWith(): array
    {
        return [
            'sale_id' => $this->sale->id,
            'machine_id' => $this->sale->machine_id,
            'product_id' => $this->sale->product_id,
            'qty' => $this->sale->qty ?? 1,
            'total' => (string) ($this->sale->total ?? $this->sale->unit_price),
            'at' => optional($this->sale->sold_at)->toIso8601String(),
        ];
    }
}
