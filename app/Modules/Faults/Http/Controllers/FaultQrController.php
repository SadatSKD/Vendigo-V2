<?php

namespace App\Modules\Faults\Http\Controllers;

use App\Enums\MachineLifecycle;
use App\Http\Controllers\Controller;
use App\Models\Machine;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * M1-3 Printable QR sheet · owner: Member 1 · Eeshan.
 * One card per machine; the QR opens /report/{code}?src=qr (drawn in the browser, resources/js/qr.js).
 * Admin: every machine in service (or one, ?machine=VND-0001). Company: its own machines (tenant scope).
 */
class FaultQrController extends Controller
{
    public function __invoke(Request $request): View
    {
        $code = $request->validate(['machine' => ['nullable', 'string', 'max:20']])['machine'] ?? null;

        $machines = Machine::query()
            ->where('lifecycle', '!=', MachineLifecycle::Retired->value)
            ->when($code, fn ($q, $c) => $q->where('code', $c))
            ->orderBy('code')->get(['id', 'code', 'name', 'address']);

        return view('modules.faults.faults-qr', ['machines' => $machines]);
    }
}
