<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusUpdated extends Notification
{
    public function __construct(public Order $order) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $number = $this->order->order_number;

        if ($this->order->status === OrderStatus::Cancelled) {
            return (new MailMessage)
                ->subject("Your order {$number} has been cancelled")
                ->greeting("Hi {$notifiable->name},")
                ->line("We're sorry to let you know that order {$number} has been cancelled.")
                ->line("We hope to see you again soon. If you didn't expect this, just reply and we'll be glad to help.")
                ->action('View your order', route('orders.show', $this->order));
        }

        return (new MailMessage)
            ->subject("Your order {$number} is now {$this->order->status->getLabel()}")
            ->greeting("Hi {$notifiable->name},")
            ->line("Your order {$number} is now {$this->order->status->getLabel()}.")
            ->action('View your order', route('orders.show', $this->order))
            ->line('Thank you for shopping with us!');
    }
}
