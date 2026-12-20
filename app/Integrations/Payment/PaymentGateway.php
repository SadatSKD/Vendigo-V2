<?php

namespace App\Integrations\Payment;

use App\Models\Payment;

/**
 * Online payment seam. Owner of the real driver (SSLCommerz sandbox): Member 2.
 * Bound in VendigoServiceProvider by config('vendigo.drivers.payment').
 */
interface PaymentGateway
{
    /** Start a payment; returns the URL to send the customer to. */
    public function initiate(Payment $payment): string;

    /** Check the data the gateway posted back to /pay/success, /pay/fail, /pay/ipn. */
    public function validate(array $callback): PaymentResult;
}
