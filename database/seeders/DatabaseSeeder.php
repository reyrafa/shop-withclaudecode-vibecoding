<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\Supplier;
use App\Models\User;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
        ]);

        $admin->assignRole(
            Role::findOrCreate(Utils::getSuperAdminName(), 'web'),
        );

        User::factory(5)->create();

        $this->call(ProductSeeder::class);

        Coupon::factory(20)->create();

        Supplier::factory(10)->create();

        $customer = User::factory()->create();
        $products = Product::all();

        foreach (range(1, 3) as $ignored) {
            $order = Order::factory()->for($customer)->create();

            $products->random(3)->each(function (Product $product) use ($order): void {
                OrderItem::factory()->for($order)->for($product)->create([
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => 2,
                    'line_total' => $product->price * 2,
                ]);
            });

            $subtotal = $order->items()->sum('line_total');
            $order->update(['subtotal' => $subtotal, 'total' => $subtotal]);
            $order->recordStatusChange(null, $order->status);
        }

        $statuses = [
            ...array_fill(0, 3, OrderStatus::Paid),
            ...array_fill(0, 5, OrderStatus::Shipped),
            OrderStatus::Delivered,
            OrderStatus::Cancelled,
        ];

        foreach ($statuses as $status) {
            $order = Order::factory()
                ->for(User::factory())
                ->when($status !== OrderStatus::Cancelled, fn ($factory) => $factory->stockDeducted())
                ->create(['status' => $status]);

            $products->random(2)->each(function (Product $product) use ($order): void {
                OrderItem::factory()->for($order)->for($product)->create([
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => 1,
                    'line_total' => $product->price,
                ]);
            });

            $order->recalculateTotals();
            $order->recordStatusChange(null, $status);
        }

        $orders = Order::all();

        Shipment::factory(15)
            ->state(fn () => ['order_id' => $orders->random()->id])
            ->create();
    }
}
