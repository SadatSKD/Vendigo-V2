<?php

namespace App\Services;

use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Setting;

/**
 * Reads settings with a fixed fallback chain: company row -> platform row -> config('vendigo.defaults').
 * Owner of the screens and extra keys: Member 4 (M4-4). Signatures are a contract: do not change them.
 */
class SettingsService
{
    /** @param  ?int  $replenisherId  null = platform level only */
    public function get(string $key, ?int $replenisherId = null, mixed $default = null): mixed
    {
        if ($replenisherId !== null) {
            $company = Setting::where('replenisher_id', $replenisherId)->where('key', $key)->first();
            if ($company) {
                return $company->value;
            }
        }

        $platform = Setting::whereNull('replenisher_id')->where('key', $key)->first();
        if ($platform) {
            return $platform->value;
        }

        return config("vendigo.defaults.$key", $default);
    }

    /** Upsert. Always write through here: MySQL's unique index does not protect NULL (platform) rows. */
    public function set(string $key, mixed $value, ?int $replenisherId = null): Setting
    {
        $setting = Setting::firstOrNew(['replenisher_id' => $replenisherId, 'key' => $key]);
        $setting->value = $value;
        $setting->save();

        return $setting;
    }

    /** Slot override -> machine override -> company setting -> platform setting -> 3. */
    public function lowStockThreshold(MachineSlot $slot, Machine $machine): int
    {
        return (int) ($slot->low_stock_threshold
            ?? $machine->low_stock_threshold
            ?? $this->get('low_stock_threshold', $machine->replenisher_id));
    }

    public function offlineAfterHours(Machine $machine): int
    {
        return (int) $this->get('offline_after_hours', $machine->replenisher_id);
    }
}
