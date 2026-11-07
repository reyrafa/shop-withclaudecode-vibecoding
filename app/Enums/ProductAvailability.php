<?php

namespace App\Enums;

enum ProductAvailability: string
{
    case Available = 'available';
    case LowStock = 'low_stock';
    case OutOfStock = 'out_of_stock';
    case Unavailable = 'unavailable';

    /**
     * States offered in the availability filter (excludes the manual "Unavailable" override).
     *
     * @return array<int, self>
     */
    public static function filterable(): array
    {
        return [self::Available, self::LowStock, self::OutOfStock];
    }

    /**
     * Only available and low stock products can be added to a cart.
     */
    public function isPurchasable(): bool
    {
        return in_array($this, [self::Available, self::LowStock], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Available => __('Available'),
            self::LowStock => __('Low stock'),
            self::OutOfStock => __('Out of stock'),
            self::Unavailable => __('Unavailable'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Available => 'green',
            self::LowStock => 'amber',
            self::OutOfStock => 'red',
            self::Unavailable => 'zinc',
        };
    }
}
