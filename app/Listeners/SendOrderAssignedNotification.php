<?php

namespace App\Listeners;

use App\Events\OrderAssigned;
use App\Notifications\OrderAssignedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendOrderAssignedNotification implements ShouldQueue
{
    public function handle(OrderAssigned $event): void
    {
        $event->deliveryStaff->notify(new OrderAssignedNotification($event->order));
    }
}
