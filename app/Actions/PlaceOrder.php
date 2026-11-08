<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    /**
     * Place a pending order for the customer, checking stock and the coupon.
     *
     * @param  array<int|string, int>  $lines  Quantities keyed by product id.
     *
     * @throws ValidationException
     */
    public function handle(
        User $customer,
        array $lines,
        string $shippingName,
        string $shippingAddress,
        ?string $couponCode = null,
    ): Order {
        if ($lines === []) {
            throw ValidationException::withMessages(['items' => __('Add at least one product to the order.')]);
        }

        return DB::transaction(function () use ($customer, $lines, $shippingName, $shippingAddress, $couponCode): Order {
            $products = Product::query()
                ->whereKey(array_keys($lines))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($lines as $productId => $quantity) {
                $product = $products->get((int) $productId);

                if ($product === null || ! $product->availability->isPurchasable()) {
                    throw ValidationException::withMessages([
                        'items' => __(':product is no longer available.', ['product' => $product === null ? __('A product') : $product->name]),
                    ]);
                }

                if ($quantity < 1 || $quantity > $product->stock) {
                    throw ValidationException::withMessages([
                        'items' => __('Only :count of :product left in stock.', ['count' => $product->stock, 'product' => $product->name]),
                    ]);
                }
            }

            $coupon = $this->resolveCoupon($couponCode);

            $order = Order::create([
                'user_id' => $customer->id,
                'coupon_id' => $coupon?->id,
                'order_number' => 'ORD-'.Str::upper(Str::random(8)),
                'status' => OrderStatus::Pending,
                'subtotal' => 0,
                'discount' => 0,
                'total' => 0,
                'shipping_name' => $shippingName,
                'shipping_address' => $shippingAddress,
                'placed_at' => now(),
            ]);

            $order->recordStatusChange(null, OrderStatus::Pending);

            foreach ($lines as $productId => $quantity) {
                $product = $products->get((int) $productId);

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $quantity,
                    'line_total' => bcmul((string) $product->price, (string) $quantity, 2),
                ]);

                $product->decrement('stock', $quantity);
            }

            $order->recalculateTotals();

            return $order;
        });
    }

    /**
     * @throws ValidationException
     */
    private function resolveCoupon(?string $code): ?Coupon
    {
        $code = trim((string) $code);

        if ($code === '') {
            return null;
        }

        $coupon = Coupon::query()->where('code', $code)->first();

        if ($coupon === null || ! $coupon->isRedeemable()) {
            throw ValidationException::withMessages(['coupon_code' => __('This coupon is invalid or has expired.')]);
        }

        return $coupon;
    }
}
