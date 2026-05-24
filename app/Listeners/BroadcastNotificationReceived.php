<?php

namespace App\Listeners;

use App\Events\NotificationReceived;
use Illuminate\Notifications\Events\NotificationSent;

class BroadcastNotificationReceived
{
    public function handle(NotificationSent $event): void
    {
        if (! in_array('database', $event->notification->via($event->notifiable), true)) {
            return;
        }

        $databaseNotification = $event->notifiable->notifications()->latest()->first();

        if (! $databaseNotification) {
            return;
        }

        $data = $databaseNotification->data;

        broadcast(new NotificationReceived(
            userId: $event->notifiable->id,
            id: $databaseNotification->id,
            title: $data['title'] ?? '',
            message: $data['message'] ?? '',
            url: $data['url'] ?? null,
            createdAt: $databaseNotification->created_at?->toIso8601String() ?? now()->toIso8601String(),
        ));
    }
}
