<?php

namespace App\Integrations\Payment;

use App\Integrations\IntegrationLog;
use App\Models\Payment;

/** No keys needed. Sends the customer to /pay/fake/{tran} where they press Pay or Fail. */
class FakePaymentGateway implements PaymentGateway
{
    public function initiate(Payment $payment): string
    {
        IntegrationLog::write('payment.fake', 'initiate', ['tran_id' => $payment->tran_id, 'amount' => (string) $payment->amount]);

        return route('pay.fake.show', $payment->tran_id);
    }

    public function validate(array $callback): PaymentResult
    {
        $ok = ($callback['status'] ?? null) === 'VALID';

        IntegrationLog::write('payment.fake', 'validate', ['success' => $ok] + $callback);

        return new PaymentResult($ok, (string) ($callback['tran_id'] ?? ''), $ok ? 'FAKE-'.($callback['tran_id'] ?? '') : null, 'fake', $callback);
    }
}
