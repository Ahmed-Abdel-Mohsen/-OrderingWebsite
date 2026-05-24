<?php

namespace App\Exceptions;

use App\Models\Order;
use RuntimeException;

class InvalidOrderTransitionException extends RuntimeException
{
    public function __construct(
        Order $order,
        string $toStatus,
        string $reason,
    ) {
        $fromStatus = $order->status->value;

        parent::__construct(
            "Cannot transition order #{$order->id} from {$fromStatus} to {$toStatus}: {$reason}"
        );
    }
}
