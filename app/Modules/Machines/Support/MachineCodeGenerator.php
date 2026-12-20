<?php

namespace App\Modules\Machines\Support;

use App\Models\Machine;

/**
 * M1-1 · Next machine code: VND-0001, VND-0002, ...
 * Counts every machine ever created (retired and soft-deleted too), so a code is never reused.
 */
class MachineCodeGenerator
{
    public const PREFIX = 'VND-';

    public function next(): string
    {
        $highest = Machine::withoutTenancy()->withTrashed()
            ->where('code', 'like', self::PREFIX.'%')
            ->pluck('code')
            ->map(fn (string $code) => (int) substr($code, strlen(self::PREFIX)))
            ->max() ?? 0;

        return self::PREFIX.str_pad((string) ($highest + 1), 4, '0', STR_PAD_LEFT);
    }
}
