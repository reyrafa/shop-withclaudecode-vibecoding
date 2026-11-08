<?php

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\RelationManagers\StatusHistoriesRelationManager;
use App\Filament\Resources\Orders\Widgets\OrderStatusStats;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(superAdmin());
});

test('an order can be created with items from the admin panel', function () {
    $customer = User::factory()->create();
    $first = Product::factory()->create(['name' => 'Widget']);
    $second = Product::factory()->create(['name' => 'Gadget']);

    Livewire::test(CreateOrder::class)
        ->fillForm([
            'user_id' => $customer->id,
            'status' => OrderStatus::Paid,
            'shipping_name' => 'Juan Dela Cruz',
            'shipping_address' => '123 Rizal Street',
            'items' => [
                ['product_id' => $first->id, 'quantity' => 2, 'unit_price' => 10.50],
                ['product_id' => $second->id, 'quantity' => 1, 'unit_price' => 4],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $order = Order::with('items')->firstOrFail();

    expect($order->user_id)->toBe($customer->id)
        ->and($order->status)->toBe(OrderStatus::Paid)
        ->and($order->order_number)->toStartWith('ORD-')
        ->and($order->placed_at)->not->toBeNull()
        ->and($order->items)->toHaveCount(2)
        ->and($order->items->pluck('product_name')->all())->toEqualCanonicalizing(['Widget', 'Gadget'])
        ->and((float) $order->items->firstWhere('product_id', $first->id)->line_total)->toBe(21.0)
        ->and((float) $order->subtotal)->toBe(25.0)
        ->and((float) $order->total)->toBe(25.0);
});

test('editing an item recalculates the order total', function () {
    $order = Order::factory()->create();
    $item = OrderItem::factory()->for($order)->create(['unit_price' => 10, 'quantity' => 1, 'line_total' => 10]);
    $order->recalculateTotals();

    $itemKey = "record-{$item->id}";

    Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
        ->fillForm(["items.{$itemKey}.quantity" => 3])
        ->call('save')
        ->assertHasNoFormErrors();

    expect((float) $item->refresh()->line_total)->toBe(30.0)
        ->and((float) $order->refresh()->total)->toBe(30.0);
});

test('invalid order data is rejected', function () {
    $product = Product::factory()->create();

    Livewire::test(CreateOrder::class)
        ->fillForm([
            'user_id' => null,
            'shipping_name' => null,
            'shipping_address' => null,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 0, 'unit_price' => 5],
            ],
        ])
        ->call('create')
        ->assertHasFormErrors([
            'user_id' => 'required',
            'shipping_name' => 'required',
            'shipping_address' => 'required',
        ])
        ->assertHasFormErrors(['items.0.quantity' => 'min']);

    Livewire::test(CreateOrder::class)
        ->fillForm(['items' => []])
        ->call('create')
        ->assertHasFormErrors(['items']);

    expect(Order::count())->toBe(0);
});

test('the orders table can be filtered by status', function () {
    $paid = Order::factory()->create(['status' => OrderStatus::Paid]);
    $pending = Order::factory()->create(['status' => OrderStatus::Pending]);

    Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$paid, $pending])
        ->filterTable('status', OrderStatus::Paid->value)
        ->assertCanSeeTableRecords([$paid])
        ->assertCanNotSeeTableRecords([$pending]);
});

test('the orders list shows a stat for every order status', function () {
    Order::factory()->count(2)->create(['status' => OrderStatus::Paid]);
    Order::factory()->create(['status' => OrderStatus::Cancelled]);

    Livewire::test(ListOrders::class)->assertSuccessful();

    $stats = Livewire::test(OrderStatusStats::class)->instance();
    $values = collect((fn () => $this->getStats())->call($stats))
        ->mapWithKeys(fn ($stat) => [(string) $stat->getLabel() => $stat->getValue()]);

    expect($values->all())->toBe([
        'Pending' => 0,
        'Paid' => 2,
        'Shipped' => 0,
        'Delivered' => 0,
        'Cancelled' => 1,
    ]);
});

test('a transition action moves the order after confirmation', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);

    Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
        ->assertActionVisible('markAsPaid')
        ->assertActionHidden('markAsDelivered')
        ->callAction('markAsPaid')
        ->assertNotified();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
});

test('transition actions are only shown for moves the status allows', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Shipped]);

    Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
        ->assertActionVisible('markAsDelivered')
        ->assertActionHidden('markAsPaid')
        ->assertActionHidden('ship')
        ->assertActionHidden('cancel');
});

test('the status cannot be changed through the edit form', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);

    Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
        ->fillForm(['status' => OrderStatus::Delivered])
        ->call('save');

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
});

test('the orders table offers transition actions per row', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Paid]);

    Livewire::test(ListOrders::class)
        ->assertActionVisible(TestAction::make('ship')->table($order))
        ->assertActionHidden(TestAction::make('markAsPaid')->table($order))
        ->callAction(TestAction::make('cancel')->table($order));

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled);
});

test('the status history relation manager lists the recorded changes', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Paid]);
    $actor = User::factory()->create(['name' => 'Alice Admin']);
    $initial = OrderStatusHistory::factory()->for($order)->to(OrderStatus::Pending)->create(['created_at' => now()->subDay()]);
    $change = OrderStatusHistory::factory()->for($order)->from(OrderStatus::Pending)->to(OrderStatus::Paid)->by($actor)->create();

    Livewire::test(StatusHistoriesRelationManager::class, [
        'ownerRecord' => $order,
        'pageClass' => EditOrder::class,
    ])
        ->assertCanSeeTableRecords([$initial, $change])
        ->assertSee('New order')
        ->assertSee('System')
        ->assertSee('Alice Admin')
        ->assertSee('Pending')
        ->assertSee('Paid');
});

test('an order created from the admin panel gets its initial history row', function () {
    $customer = User::factory()->create();
    $product = Product::factory()->create();

    Livewire::test(CreateOrder::class)
        ->fillForm([
            'user_id' => $customer->id,
            'status' => OrderStatus::Paid,
            'shipping_name' => 'Juan Dela Cruz',
            'shipping_address' => '123 Rizal Street',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $history = Order::firstOrFail()->statusHistories()->sole();

    expect($history->from_status)->toBeNull()
        ->and($history->to_status)->toBe(OrderStatus::Paid);
});

test('the view page shows the customer, items, coupon, totals and status history', function () {
    $customer = User::factory()->create(['name' => 'Carla Customer', 'email' => 'carla@example.test']);
    $coupon = Coupon::factory()->create(['code' => 'SAVE30', 'discount' => '30.00']);
    $order = Order::factory()->for($customer)->create([
        'coupon_id' => $coupon->id,
        'status' => OrderStatus::Paid,
        'shipping_name' => 'Juan Dela Cruz',
        'shipping_address' => '123 Rizal Street',
    ]);
    OrderItem::factory()->for($order)->create([
        'product_name' => 'Blue Widget',
        'unit_price' => '100.00',
        'quantity' => 2,
        'line_total' => '200.00',
    ]);
    $order->recalculateTotals();
    OrderStatusHistory::factory()->for($order)->from(OrderStatus::Pending)->to(OrderStatus::Paid)->create();

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->assertSuccessful()
        ->assertSee('Carla Customer')
        ->assertSee('carla@example.test')
        ->assertSee('Juan Dela Cruz')
        ->assertSee('123 Rizal Street')
        ->assertSee('Blue Widget')
        ->assertSee('SAVE30')
        ->assertSee('₱200.00')
        ->assertSee('₱30.00')
        ->assertSee('₱170.00')
        ->assertSee('Paid');

    Livewire::test(StatusHistoriesRelationManager::class, [
        'ownerRecord' => $order,
        'pageClass' => ViewOrder::class,
    ])->assertSee('Paid');
});

test('the orders table status filter accepts several statuses', function () {
    $paid = Order::factory()->create(['status' => OrderStatus::Paid]);
    $shipped = Order::factory()->create(['status' => OrderStatus::Shipped]);
    $pending = Order::factory()->create(['status' => OrderStatus::Pending]);

    Livewire::test(ListOrders::class)
        ->filterTable('status', [OrderStatus::Paid->value, OrderStatus::Shipped->value])
        ->assertCanSeeTableRecords([$paid, $shipped])
        ->assertCanNotSeeTableRecords([$pending]);
});

test('the orders table can be filtered by a placed date range', function () {
    $old = Order::factory()->create(['placed_at' => now()->subDays(30)]);
    $recent = Order::factory()->create(['placed_at' => now()->subDays(2)]);
    $future = Order::factory()->create(['placed_at' => now()->addDays(10)]);

    Livewire::test(ListOrders::class)
        ->filterTable('placed_at', [
            'from' => now()->subDays(5)->toDateString(),
            'until' => now()->toDateString(),
        ])
        ->assertCanSeeTableRecords([$recent])
        ->assertCanNotSeeTableRecords([$old, $future]);
});

test('the apply and remove coupon actions work on a pending order', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);
    OrderItem::factory()->for($order)->create(['unit_price' => '100.00', 'quantity' => 1, 'line_total' => '100.00']);
    $order->recalculateTotals();
    $coupon = Coupon::factory()->create(['discount' => '30.00']);

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->assertActionVisible('applyCoupon')
        ->assertActionHidden('removeCoupon')
        ->callAction('applyCoupon', ['coupon_id' => $coupon->id])
        ->assertNotified();

    expect($order->fresh()->coupon_id)->toBe($coupon->id)
        ->and($order->fresh()->total)->toBe('70.00');

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->callAction('removeCoupon')
        ->assertNotified();

    expect($order->fresh()->coupon_id)->toBeNull()
        ->and($order->fresh()->total)->toBe('100.00');
});

test('the coupon actions are hidden when the order is not pending', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Paid]);

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->assertActionHidden('applyCoupon')
        ->assertActionHidden('removeCoupon');
});

test('marking an order as paid without enough stock shows a notification and keeps it pending', function () {
    $product = Product::factory()->create(['stock' => 1]);
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);
    OrderItem::factory()->for($order)->for($product)->create(['quantity' => 3]);

    Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
        ->callAction('markAsPaid')
        ->assertNotified();

    expect($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($product->fresh()->stock)->toBe(1);
});

test('items are editable on a pending order and read-only otherwise', function () {
    $pending = Order::factory()->create(['status' => OrderStatus::Pending]);
    $paid = Order::factory()->create(['status' => OrderStatus::Paid]);

    Livewire::test(EditOrder::class, ['record' => $pending->getRouteKey()])
        ->assertFormFieldIsEnabled('items');

    Livewire::test(EditOrder::class, ['record' => $paid->getRouteKey()])
        ->assertFormFieldIsDisabled('items');
});
