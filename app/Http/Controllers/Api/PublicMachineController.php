<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use Illuminate\Http\JsonResponse;

/** Feeds the map and the public finder. Whitelisted columns only. */
class PublicMachineController extends Controller
{
    public function index(): JsonResponse
    {
        $machines = Machine::visibleOnMap()
            ->with(['distributor:id,company_name,brand,logo_path', 'slots' => fn ($q) => $q->whereNotNull('product_id')->with('product:id,name,unit_price,is_active,image_path')])
            ->get(['id', 'code', 'name', 'address', 'lat', 'lng', 'lifecycle', 'operational_status', 'distributor_id']);

        return response()->json([
            'data' => $machines->map(fn (Machine $m) => [
                'code' => $m->code,
                'name' => $m->name,
                'address' => $m->address,
                'lat' => $m->lat,
                'lng' => $m->lng,
                'lifecycle' => $m->lifecycle->value,
                'status' => $m->operational_status?->value,
                'brand' => $m->distributor?->brand ?: $m->distributor?->company_name,
                'logo' => $m->distributor?->logo_url,
                'products' => $m->slots
                    ->filter(fn ($s) => $s->product?->is_active)
                    ->groupBy('product_id')
                    ->map(fn ($slots) => [
                        'name' => $slots->first()->product->name,
                        'image' => $slots->first()->product->image_url,
                        'price' => (float) $slots->first()->product->unit_price,
                        'in_stock' => $slots->sum('current_qty') > 0,
                    ])->values(),
            ])->values(),
        ]);
    }
}
