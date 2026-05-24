<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeliveryQueueUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array{id: int, status: string, customer_name: string, total: string, created_at: string}  $orderSummary
     */
    public function __construct(
        public int $deliveryUserId,
        public string $action,
        public array $orderSummary,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('delivery.'.$this->deliveryUserId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'delivery.queue.updated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'action' => $this->action,
            'order' => $this->orderSummary,
        ];
    }
}
