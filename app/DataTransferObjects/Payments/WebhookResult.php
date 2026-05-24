<?php

namespace App\DataTransferObjects\Payments;

readonly class WebhookResult
{
    public function __construct(
        public bool $processed,
        public ?string $providerEventId = null,
        public ?string $providerReference = null,
        public ?string $status = null,
    ) {}
}
