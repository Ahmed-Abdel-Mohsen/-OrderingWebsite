<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderDeliveredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Order Delivered'))
            ->line(__('Your order #:id has been delivered. Enjoy your meal!', ['id' => $this->order->id]))
            ->action(__('View Order'), route('customer.orders.show', $this->order));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('Order Delivered'),
            'message' => __('Your order #:id has been delivered.', ['id' => $this->order->id]),
            'order_id' => $this->order->id,
            'url' => route('customer.orders.show', $this->order),
        ];
    }
}
