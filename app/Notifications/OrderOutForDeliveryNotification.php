<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderOutForDeliveryNotification extends Notification implements ShouldQueue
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
            ->subject(__('Order Out for Delivery'))
            ->line(__('Your order #:id is on its way!', ['id' => $this->order->id]))
            ->action(__('View Order'), route('customer.orders.show', $this->order));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('Order Out for Delivery'),
            'message' => __('Your order #:id is out for delivery.', ['id' => $this->order->id]),
            'order_id' => $this->order->id,
            'url' => route('customer.orders.show', $this->order),
        ];
    }
}
