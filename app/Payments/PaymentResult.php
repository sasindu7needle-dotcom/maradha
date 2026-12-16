<?php

namespace App\Payments;

use App\Enums\PaymentStatus;

/** What a gateway says happened to one payment. */
final readonly class PaymentResult
{
    /** @param array<string, mixed> $payload raw response to keep, without card details */
    public function __construct(
        public string $gatewayRef,
        public PaymentStatus $status,
        public array $payload = [],
    ) {}
}
