<?php

namespace App\Concerns;

use App\Models\Product;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

trait InteractsWithSessionCart
{
    /**
     * Cart lines for the products that can still be bought. Quantities are clamped
     * to current stock and unavailable products are dropped from the session.
     *
     * @return Collection<int, array{product: Product, quantity: int, lineTotal: string}>
     */
    #[Computed]
    public function lines(): Collection
    {
        $cart = session('cart', []);

        $products = Product::query()
            ->with('category')
            ->whereKey(array_keys($cart))
            ->get()
            ->keyBy('id');

        $lines = collect($cart)
            ->map(function (int $quantity, int|string $productId) use ($products): ?array {
                $product = $products->get((int) $productId);

                if ($product === null || ! $product->availability->isPurchasable()) {
                    return null;
                }

                $quantity = max(1, min($quantity, $product->stock));

                return [
                    'product' => $product,
                    'quantity' => $quantity,
                    'lineTotal' => bcmul((string) $product->price, (string) $quantity, 2),
                ];
            })
            ->filter();

        session(['cart' => $lines->map(fn (array $line): int => $line['quantity'])->all()]);

        return $lines->values();
    }

    #[Computed]
    public function pieces(): int
    {
        return (int) $this->lines->sum('quantity');
    }

    #[Computed]
    public function total(): string
    {
        return $this->lines->reduce(
            fn (string $carry, array $line): string => bcadd($carry, $line['lineTotal'], 2),
            '0.00',
        );
    }
}
