<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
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
     * @throws DomainException
     */
    public function moveTo(OrderStatus $next): void
    {
        if (! $this->status->canMoveTo($next)) {
            throw new DomainException("An order cannot move from {$this->status->value} to {$next->value}.");
        }

        $previous = $this->status;

        DB::transaction(function () use ($previous, $next): void {
            $this->update(['status' => $next]);
            $this->recordStatusChange($previous, $next);
        });

        OrderStatusChanged::dispatch($this, $previous);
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
