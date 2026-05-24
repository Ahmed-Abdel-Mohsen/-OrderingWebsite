<?php

namespace App\DataTransferObjects\Payments;

readonly class PaymentSessionResult
{
    public function __construct(
        public string $redirectUrl,
        public string $providerReference,
    ) {}
}
