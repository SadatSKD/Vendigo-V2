<?php

namespace App\Modules\Applications\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/** M2-1 Machine application, approval and online payment · owner: Member 2 · Mehbub. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class PaymentCallbackController extends Controller
{
    /** TODO M2-1: verify the gateway callback and update the payment. */
    public function success(): Response
    {
        return response('stub: pay.success');
    }

    /** TODO M2-1: verify the gateway callback and update the payment. */
    public function fail(): Response
    {
        return response('stub: pay.fail');
    }

    /** TODO M2-1: verify the gateway callback and update the payment. */
    public function cancel(): Response
    {
        return response('stub: pay.cancel');
    }

    /** TODO M2-1: verify the gateway callback and update the payment. */
    public function ipn(): Response
    {
        return response('stub: pay.ipn');
    }
}
