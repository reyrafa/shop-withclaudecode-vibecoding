<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Exceptions\InsufficientStockException;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'user_id',
    'coupon_id',
    'order_number',
    'status',
    'subtotal',
    'discount',
    'total',
    'shipping_name',
    'shipping_address',
    'placed_at',
    'stock_deducted_at',
])]
class Order extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'placed_at' => 'datetime',
            'stock_deducted_at' => 'datetime',
        ];
    }

    /**
     * Get the customer who placed the order.
     *
     * @return BelongsTo<User, Order>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the coupon applied to the order.
     *
     * @return BelongsTo<Coupon, Order>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Get the shipments of the order.
     *
     * @return HasMany<Shipment, Order>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /**
     * Get the line items of the order.
     *
     * @return HasMany<OrderItem, Order>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Move the order to a new status, refusing transitions its current status does not allow.
     *
     * Paying takes the stock and cancelling gives it back, atomically with the status change.
     *
     * @throws DomainException
     * @throws InsufficientStockException
     */
    public function moveTo(OrderStatus $next): void
    {
        if (! $this->status->canMoveTo($next)) {
            throw new DomainException("An order cannot move from {$this->status->value} to {$next->value}.");
        }

        $previous = $this->status;

        DB::transaction(function () use ($previous, $next): void {
            if ($next === OrderStatus::Paid) {
                $this->deductStock();
            } elseif ($next === OrderStatus::Cancelled) {
                $this->restoreStock();
            }

            $this->update(['status' => $next]);
            $this->recordStatusChange($previous, $next);
        });

        OrderStatusChanged::dispatch($this, $previous);
    }

    /**
     * Take the order's quantities out of stock, once.
     *
     * @throws InsufficientStockException
     */
    public function deductStock(): void
    {
        if ($this->stock_deducted_at !== null) {
            return;
        }

        DB::transaction(function (): void {
            $quantities = $this->items()
                ->whereNotNull('product_id')
                ->selectRaw('product_id, SUM(quantity) as quantity')
                ->groupBy('product_id')
                ->pluck('quantity', 'product_id');

            $products = Product::query()
                ->whereKey($quantities->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($products as $product) {
                if ($product->stock < (int) $quantities[$product->id]) {
                    throw new InsufficientStockException($product);
                }
            }

            foreach ($products as $product) {
                $product->decrement('stock', (int) $quantities[$product->id]);
            }

            $this->forceFill(['stock_deducted_at' => now()])->save();
        });
    }

    /**
     * Give the order's quantities back to stock, if they were taken.
     */
    public function restoreStock(): void
    {
        if ($this->stock_deducted_at === null) {
            return;
        }

        DB::transaction(function (): void {
            $this->items()
                ->whereNotNull('product_id')
                ->selectRaw('product_id, SUM(quantity) as quantity')
                ->groupBy('product_id')
                ->orderBy('product_id')
                ->pluck('quantity', 'product_id')
                ->each(fn ($quantity, $productId) => Product::query()->whereKey($productId)->increment('stock', (int) $quantity));

            $this->forceFill(['stock_deducted_at' => null])->save();
        });
    }

    /**
     * Apply a redeemable coupon to a pending order.
     *
     * @throws DomainException
     */
    public function applyCoupon(Coupon $coupon): void
    {
        if ($this->status !== OrderStatus::Pending) {
            throw new DomainException('A coupon can only be applied to a pending order.');
        }

        if (! $coupon->isRedeemable()) {
            throw new DomainException('This coupon is invalid or has expired.');
        }

        DB::transaction(function () use ($coupon): void {
            $this->forceFill(['coupon_id' => $coupon->id]);
            $this->recalculateTotals();
        });
    }

    /**
     * Remove the coupon from a pending order.
     *
     * @throws DomainException
     */
    public function removeCoupon(): void
    {
        if ($this->status !== OrderStatus::Pending) {
            throw new DomainException('A coupon can only be removed from a pending order.');
        }

        DB::transaction(function (): void {
            $this->forceFill(['coupon_id' => null]);
            $this->recalculateTotals();
        });
    }

    /**
     * Record a status change in the order's history, attributed to the authenticated user if any.
     */
    public function recordStatusChange(?OrderStatus $from, OrderStatus $to): OrderStatusHistory
    {
        return $this->statusHistories()->create([
            'user_id' => Auth::id(),
            'from_status' => $from,
            'to_status' => $to,
        ]);
    }

    /**
     * Get the status history of the order, newest first.
     *
     * @return HasMany<OrderStatusHistory, Order>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('created_at')->latest('id');
    }

    /**
     * Recalculate the subtotal, discount and total from the order's line items and coupon.
     */
    public function recalculateTotals(): void
    {
        $subtotal = number_format((float) $this->items()->sum('line_total'), 2, '.', '');
        $discount = $this->coupon_id === null
            ? '0.00'
            : self::cappedDiscount((string) $this->coupon()->value('discount'), $subtotal);

        $this->forceFill([
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => bcsub($subtotal, $discount, 2),
        ])->save();
    }

    /**
     * A coupon discount can never exceed the amount it is applied to.
     */
    public static function cappedDiscount(string $discount, string $subtotal): string
    {
        return bccomp($discount, $subtotal, 2) === 1 ? bcadd($subtotal, '0', 2) : bcadd($discount, '0', 2);
    }
}
