<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'order_number' => 'ORD-'.fake()->unique()->numerify('########'),
            'status' => OrderStatus::Pending,
            'subtotal' => 0,
            'discount' => 0,
            'total' => 0,
            'shipping_name' => fake()->name(),
            'shipping_address' => fake()->address(),
            'placed_at' => now(),
        ];
    }

    /**
     * Indicate that the order's stock has already been taken.
     */
    public function stockDeducted(): static
    {
        return $this->state(fn (): array => ['stock_deducted_at' => now()]);
    }
}
