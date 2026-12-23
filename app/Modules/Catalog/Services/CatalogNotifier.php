<?php

namespace App\Modules\Catalog\Services;

use App\Events\CatalogChanged;
use App\Events\MachineUpdated;
use App\Models\Machine;
use App\Models\Product;

/**
 * Tells everyone who is watching that the catalog or a slot layout changed, so nothing needs a reload:
 *  - CatalogChanged  -> the company's and the admin's open product / slot pages (private channels)
 *  - MachineUpdated  -> the public finder, the map and the simulator (public channel, public payload only)
 */
class CatalogNotifier
{
    public function productChanged(Product $product, string $what = 'product'): void
    {
        CatalogChanged::dispatch($product->distributor_id, $what);

        Machine::withoutTenancy()
            ->whereIn('id', $product->slots()->pluck('machine_id')->unique())
            ->get()
            ->each(fn (Machine $m) => MachineUpdated::dispatch($m, $m->operational_status, $m->operational_status));
    }

    public function slotsChanged(Machine $machine): void
    {
        if ($machine->distributor_id) {
            CatalogChanged::dispatch($machine->distributor_id, 'slots', $machine->id);
        }

        MachineUpdated::dispatch($machine, $machine->operational_status, $machine->operational_status);
    }
}
