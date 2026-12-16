<?php

namespace App\Modules\Faults\Http\Controllers;

use App\Enums\FaultSource;
use App\Enums\FaultType;
use App\Enums\MachineLifecycle;
use App\Enums\Severity;
use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Modules\Faults\Actions\FaultWorkflow;
use App\Modules\Faults\Http\Requests\ReportFaultRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * M1-3 Public "Report a problem" page · owner: Member 1 · Eeshan.
 * The machine's QR code points here (/report/{code}?src=qr). No login needed (BR-11); posting is
 * rate-limited per IP (routes/modules/faults.php) and has a honeypot field against bots.
 */
class ReportFaultController extends Controller
{
    public function create(Request $request, string $code): View
    {
        return view('modules.faults.faults-report', [
            'machine' => $this->machine($code),
            'typeOptions' => FaultType::options(),
            'severityOptions' => Severity::options(),
            'source' => $request->query('src') === 'qr' ? 'qr' : 'web',
        ]);
    }

    public function store(ReportFaultRequest $request, string $code, FaultWorkflow $workflow): RedirectResponse
    {
        $machine = $this->machine($code);

        if ($request->filled('website')) {
            return redirect()->route('faults.report.done', $machine->code); // bot: pretend it worked, save nothing
        }

        $fault = $workflow->report($machine, $request->validated(), $request->user(),
            $request->input('source') === 'qr' ? FaultSource::Qr : FaultSource::Web);

        return redirect()->route('faults.report.done', $machine->code)->with('fault_ref', $fault->id);
    }

    public function done(string $code): View
    {
        return view('modules.faults.faults-report-done', ['machine' => $this->machine($code), 'ref' => session('fault_ref')]);
    }

    /** Any machine that is still in service; a retired one has no page (404). */
    private function machine(string $code): Machine
    {
        return Machine::withoutTenancy()->where('code', $code)->where('lifecycle', '!=', MachineLifecycle::Retired->value)->firstOrFail();
    }
}
