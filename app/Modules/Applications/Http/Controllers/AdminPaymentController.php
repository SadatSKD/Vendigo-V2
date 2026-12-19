<?php

namespace App\Modules\Applications\Http\Controllers;

use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M2-1 Fees and payments (admin side) · owner: Member 2 · Mehbub. Read-only list; refunds and receipts are still to build. */
class AdminPaymentController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate([
            'status' => ['nullable', 'in:'.implode(',', array_column(PaymentStatus::cases(), 'value'))],
            'kind' => ['nullable', 'in:'.implode(',', array_column(PaymentKind::cases(), 'value'))],
        ]);

        $totals = Payment::withoutTenancy()->selectRaw('status, count(*) n, sum(amount) total')->groupBy('status')->get()->keyBy('status');

        $payments = Payment::withoutTenancy()->with(['payer:id,name', 'distributor:id,company_name,brand', 'payable'])
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['kind'] ?? null, fn ($q, $v) => $q->where('kind', $v))
            ->latest()->paginate(15)->withQueryString();

        return view('modules.applications.admin-payments-index', [
            'payments' => $payments, 'totals' => $totals,
            'statusOptions' => PaymentStatus::options(), 'kindOptions' => PaymentKind::options(),
        ]);
    }
}
