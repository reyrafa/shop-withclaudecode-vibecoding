<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderStatusHistory>
 */
class OrderStatusHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'user_id' => null,
            'from_status' => null,
            'to_status' => OrderStatus::Pending,
        ];
    }

    /**
     * Set the status the order moved from.
     */
    public function from(?OrderStatus $status): static
    {
        return $this->state(['from_status' => $status]);
    }

    /**
     * Set the status the order moved to.
     */
    public function to(OrderStatus $status): static
    {
        return $this->state(['to_status' => $status]);
    }

    /**
     * Set the user who made the change.
     */
    public function by(User $user): static
    {
        return $this->state(['user_id' => $user->id]);
    }
}
