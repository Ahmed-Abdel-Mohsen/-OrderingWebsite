<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderConfirmedNotification extends Notification implements ShouldQueue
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
            ->subject(__('Order Confirmed'))
            ->line(__('Your order #:id has been confirmed and is being prepared.', ['id' => $this->order->id]))
            ->action(__('View Order'), route('customer.orders.show', $this->order));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('Order Confirmed'),
            'message' => __('Your order #:id has been confirmed.', ['id' => $this->order->id]),
            'order_id' => $this->order->id,
            'url' => route('customer.orders.show', $this->order),
        ];
    }
}
