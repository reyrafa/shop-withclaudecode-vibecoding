<?php

namespace App\Models;

use App\Enums\ProductAvailability;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable(['category_id', 'supplier_id', 'name', 'description', 'price', 'stock', 'image', 'is_available'])]
class Product extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    /**
     * Stock at or below this quantity (but above zero) counts as low stock.
     */
    public const LOW_STOCK_THRESHOLD = 5;

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('products')
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Fit::Crop, 150, 150)
            ->performOnCollections('products')
            ->nonQueued();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'is_available' => 'boolean',
        ];
    }

    /**
     * get the category of the product
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * get the supplier of the product
     *
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * get the order items that purchased this product
     *
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * The availability state derived from the toggle and the stock level.
     *
     * @return Attribute<ProductAvailability, never>
     */
    protected function availability(): Attribute
    {
        return Attribute::get(fn (): ProductAvailability => match (true) {
            ! $this->is_available => ProductAvailability::Unavailable,
            $this->stock <= 0 => ProductAvailability::OutOfStock,
            $this->stock <= self::LOW_STOCK_THRESHOLD => ProductAvailability::LowStock,
            default => ProductAvailability::Available,
        });
    }

    /**
     * Public URL of the product image, or null when there is none.
     *
     * @return Attribute<string|null, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->getFirstMediaUrl('products') ?: ($this->image ? Storage::disk('public')->url($this->image) : null));
    }

    /**
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        $query->when($term !== '', fn (Builder $query) => $query->where(
            'name',
            'like',
            '%'.addcslashes($term, '%_\\').'%'
        ));
    }

    /**
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function inCategory(Builder $query, int|string|null $categoryId): void
    {
        $query->when($categoryId, fn (Builder $query) => $query->where('category_id', $categoryId));
    }

    /**
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function priceBetween(Builder $query, int|float|string|null $min, int|float|string|null $max): void
    {
        $query
            ->when(is_numeric($min), fn (Builder $query) => $query->where('price', '>=', $min))
            ->when(is_numeric($max), fn (Builder $query) => $query->where('price', '<=', $max));
    }

    /**
     * Restrict to a single availability state (null means no restriction).
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function withAvailability(Builder $query, ?ProductAvailability $availability): void
    {
        match ($availability) {
            ProductAvailability::Unavailable => $query->where('is_available', false),
            ProductAvailability::OutOfStock => $query->where('is_available', true)->where('stock', '<=', 0),
            ProductAvailability::LowStock => $query->where('is_available', true)
                ->whereBetween('stock', [1, self::LOW_STOCK_THRESHOLD]),
            ProductAvailability::Available => $query->where('is_available', true)
                ->where('stock', '>', self::LOW_STOCK_THRESHOLD),
            null => null,
        };
    }
}
