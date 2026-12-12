<?php

namespace App\Integrations\Payment;

use App\Models\Payment;
use LogicException;

/** TODO (Member 2, M2-1): real SSLCommerz sandbox driver. Use config('vendigo.sslcommerz'). */
class SslCommerzGateway implements PaymentGateway
{
    public function initiate(Payment $payment): string
    {
        throw new LogicException('SslCommerzGateway is not written yet (Member 2). Set PAYMENT_DRIVER=fake.');
    }

    public function validate(array $callback): PaymentResult
    {
        throw new LogicException('SslCommerzGateway is not written yet (Member 2). Set PAYMENT_DRIVER=fake.');
    }
}
