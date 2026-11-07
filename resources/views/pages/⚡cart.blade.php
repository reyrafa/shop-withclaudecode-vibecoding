<?php

use App\Concerns\InteractsWithSessionCart;
use App\Models\Product;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Your cart')] class extends Component {
    use InteractsWithSessionCart;

    public function increment(int $productId): void
    {
        $this->changeQuantity($productId, 1);
    }

    public function decrement(int $productId): void
    {
        $this->changeQuantity($productId, -1);
    }

    public function setQuantity(int $productId, int|string $quantity): void
    {
        $this->changeQuantity($productId, (int) $quantity, absolute: true);
    }

    public function remove(int $productId): void
    {
        $cart = session('cart', []);
        unset($cart[$productId]);
        session(['cart' => $cart]);

        unset($this->lines, $this->pieces, $this->total);
    }

    private function changeQuantity(int $productId, int $amount, bool $absolute = false): void
    {
        $cart = session('cart', []);

        if (! isset($cart[$productId])) {
            return;
        }

        $product = Product::find($productId);

        if ($product === null || ! $product->availability->isPurchasable()) {
            $this->remove($productId);

            return;
        }

        $quantity = $absolute ? $amount : $cart[$productId] + $amount;
        $cart[$productId] = max(1, min($quantity, $product->stock));
        session(['cart' => $cart]);

        unset($this->lines, $this->pieces, $this->total);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6" data-test="cart">
    <div class="flex flex-col gap-2">
        <div>
            <flux:button :href="route('dashboard')" variant="ghost" icon="arrow-left" wire:navigate>
                {{ __('Continue shopping') }}
            </flux:button>
        </div>
        <flux:heading size="xl" level="1">{{ __('Your cart') }}</flux:heading>
        @if ($this->lines->isNotEmpty())
            <flux:text>{{ trans_choice(':count item|:count items', $this->lines->count()) }}</flux:text>
        @endif
    </div>

    @if ($this->lines->isEmpty())
        <div class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-neutral-300 px-6 py-16 text-center dark:border-neutral-600" data-test="cart-empty">
            <flux:icon name="shopping-cart" class="size-10 text-zinc-400" />
            <flux:heading size="lg" level="2">{{ __('Your cart is empty') }}</flux:heading>
            <flux:text class="max-w-md">{{ __('Add a product from the dashboard and it will show up here.') }}</flux:text>
            <flux:button :href="route('dashboard')" variant="primary" wire:navigate>{{ __('Browse products') }}</flux:button>
        </div>
    @else
        <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
            <section aria-label="{{ __('Cart items') }}" class="flex min-w-0 flex-1 flex-col divide-y divide-neutral-200 rounded-xl border border-neutral-200 dark:divide-neutral-700 dark:border-neutral-700">
                @foreach ($this->lines as $line)
                    @php($product = $line['product'])
                    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center" wire:key="cart-line-{{ $product->id }}" data-test="cart-line">
                        <div class="flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                            @if ($product->image_url)
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="size-full object-cover" />
                            @else
                                <flux:icon name="chart-bar" class="size-9 text-zinc-400" />
                            @endif
                        </div>

                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <flux:heading>{{ $product->name }}</flux:heading>
                            <flux:text class="text-sm">{{ $product->category->name }}</flux:text>
                            <flux:text class="text-sm">{{ config('app.seo.currency_symbol') }}{{ number_format((float) $product->price, 2) }} {{ __('each') }}</flux:text>
                            @if ($product->stock <= \App\Models\Product::LOW_STOCK_THRESHOLD)
                                <div><flux:badge size="sm" color="amber">{{ __('Only :count left', ['count' => $product->stock]) }}</flux:badge></div>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <flux:button icon="minus" wire:click="decrement({{ $product->id }})" :aria-label="__('Decrease quantity')" data-test="decrement" />
                            <flux:input
                                type="number"
                                min="1"
                                :max="$product->stock"
                                :value="$line['quantity']"
                                wire:change="setQuantity({{ $product->id }}, $event.target.value)"
                                :aria-label="__('Quantity')"
                                class="w-20 text-center"
                                data-test="quantity"
                            />
                            <flux:button icon="plus" wire:click="increment({{ $product->id }})" :aria-label="__('Increase quantity')" data-test="increment" />
                        </div>

                        <div class="flex items-center justify-between gap-2 sm:w-28 sm:flex-col sm:items-end">
                            <span class="text-lg font-semibold" data-test="line-total">{{ config('app.seo.currency_symbol') }}{{ number_format((float) $line['lineTotal'], 2) }}</span>
                            <flux:button size="sm" variant="subtle" class="text-red-600! dark:text-red-400!" wire:click="remove({{ $product->id }})" data-test="remove">{{ __('Remove') }}</flux:button>
                        </div>
                    </div>
                @endforeach
            </section>

            <aside aria-label="{{ __('Order summary') }}" class="flex w-full flex-col gap-4 rounded-xl border border-neutral-200 p-6 lg:max-w-sm dark:border-neutral-700">
                <flux:heading size="lg" level="2">{{ __('Order summary') }}</flux:heading>

                <div class="flex justify-between">
                    <flux:text>{{ trans_choice('Subtotal (:count piece)|Subtotal (:count pieces)', $this->pieces) }}</flux:text>
                    <span>{{ config('app.seo.currency_symbol') }}{{ number_format((float) $this->total, 2) }}</span>
                </div>
                <div class="flex justify-between">
                    <flux:text>{{ __('Shipping') }}</flux:text>
                    <flux:text>{{ __('Calculated at checkout') }}</flux:text>
                </div>

                <flux:separator />

                <div class="flex items-baseline justify-between">
                    <span class="font-medium">{{ __('Total') }}</span>
                    <span class="text-2xl font-semibold" data-test="cart-total">{{ config('app.seo.currency_symbol') }}{{ number_format((float) $this->total, 2) }}</span>
                </div>

                <flux:button :href="route('checkout')" variant="primary" icon-trailing="arrow-right" wire:navigate data-test="checkout-link">{{ __('Checkout') }}</flux:button>
                <flux:button :href="route('dashboard')" variant="ghost" wire:navigate>{{ __('Continue shopping') }}</flux:button>
            </aside>
        </div>
    @endif
</div>
