<?php

namespace App\Integrations\Payment;

/** What the gateway tells us after the customer paid (or did not). */
final class PaymentResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $tranId,
        public readonly ?string $valId = null,
        public readonly ?string $method = null,
        public readonly array $payload = [],
    ) {}
}
