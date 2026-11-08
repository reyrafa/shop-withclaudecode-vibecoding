<?php

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Notifications\OrderStatusUpdated;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

test('moving an order dispatches the status changed event', function () {
    Event::fake([OrderStatusChanged::class]);
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);

    $order->moveTo(OrderStatus::Paid);

    Event::assertDispatched(OrderStatusChanged::class, fn ($event) => $event->order->is($order)
        && $event->previousStatus === OrderStatus::Pending);
});

test('a refused move dispatches no event', function () {
    Event::fake([OrderStatusChanged::class]);
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);

    try {
        $order->moveTo(OrderStatus::Delivered);
    } catch (DomainException) {
    }

    Event::assertNotDispatched(OrderStatusChanged::class);
});

test('the customer is emailed the order number, new status and a link', function () {
    Notification::fake();
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);

    $order->moveTo(OrderStatus::Paid);

    Notification::assertSentTo($order->user, OrderStatusUpdated::class, function ($notification) use ($order) {
        $mail = $notification->toMail($order->user);

        return str_contains($mail->subject, $order->order_number)
            && str_contains($mail->subject, 'Paid')
            && $mail->actionUrl === route('orders.show', $order);
    });
});

test('a cancelled order gets a friendlier message', function () {
    Notification::fake();
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);

    $order->moveTo(OrderStatus::Cancelled);

    Notification::assertSentTo($order->user, OrderStatusUpdated::class, function ($notification) use ($order) {
        $mail = $notification->toMail($order->user);

        return str_contains($mail->subject, 'cancelled')
            && in_array("We're sorry to let you know that order {$order->order_number} has been cancelled.", $mail->introLines, true);
    });
});
