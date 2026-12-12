<?php

namespace App\Integrations\Payment;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Contracts\View\View;

/** The pretend payment page. Only exists while PAYMENT_DRIVER=fake. */
class FakePaymentController extends Controller
{
    public function show(string $tran): View
    {
        abort_unless(config('vendigo.drivers.payment') === 'fake', 404);

        $payment = Payment::withoutTenancy()->where('tran_id', $tran)->firstOrFail();

        return view('integrations.fake-payment', ['payment' => $payment]);
    }
}
