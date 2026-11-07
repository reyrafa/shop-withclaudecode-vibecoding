<?php

use App\Models\Product;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Add to cart')] class extends Component {
    public Product $product;

    public int $quantity = 1;

    public function mount(Product $product): void
    {
        abort_unless($product->availability->isPurchasable(), 404);

        $this->product = $product->load('category');
    }

    public function increment(): void
    {
        $this->quantity = min($this->quantity + 1, $this->product->stock);
    }

    public function decrement(): void
    {
        $this->quantity = max($this->quantity - 1, 1);
    }

    public function addToCart(): void
    {
        $product = $this->product->fresh();

        abort_unless($product->availability->isPurchasable(), 404);

        $this->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.$product->stock],
        ]);

        $cart = session('cart', []);
        $cart[$product->id] = min(($cart[$product->id] ?? 0) + $this->quantity, $product->stock);

        session(['cart' => $cart]);

        $this->product = $product->load('category');
        $this->quantity = 1;

        Flux::toast(variant: 'success', text: __('Added to cart.'));
    }

    #[Computed]
    public function subtotal(): float
    {
        return (float) $this->product->price * max($this->quantity, 0);
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function products(): Collection
    {
        return Product::query()->with('category')->latest('id')->limit(8)->get();
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-8">
    <div>
        <flux:button :href="route('dashboard')" variant="ghost" icon="arrow-left" wire:navigate>
            {{ __('Back to Dashboard') }}
        </flux:button>
    </div>

    <div class="grid gap-10 lg:grid-cols-2" data-test="add-to-cart">
        <div class="flex aspect-4/3 items-center justify-center overflow-hidden rounded-xl border border-neutral-200 bg-zinc-100 dark:border-neutral-700 dark:bg-zinc-800">
            @if ($product->image_url)
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="size-full object-cover" />
            @else
                <flux:icon name="chart-bar" class="size-20 text-zinc-400" />
            @endif
        </div>

        <div class="flex flex-col gap-4">
            <flux:text>{{ $product->category->name }}</flux:text>
            <flux:heading size="xl" level="1">{{ $product->name }}</flux:heading>

            <div class="flex items-center gap-3">
                <span class="text-3xl font-semibold">{{ config('app.seo.currency_symbol') }}{{ number_format((float) $product->price, 2) }}</span>
                <flux:badge size="sm" :color="$product->availability->color()">{{ $product->availability->label() }}</flux:badge>
            </div>

            <flux:text>{{ __('Stock: :count available', ['count' => $product->stock]) }}</flux:text>

            <flux:separator />

            <form wire:submit="addToCart" class="flex flex-col gap-4">
                <flux:field>
                    <flux:label>{{ __('How many do you want to buy?') }}</flux:label>
                    <div class="flex items-center gap-2">
                        <flux:button icon="minus" wire:click="decrement" :aria-label="__('Decrease quantity')" data-test="decrement" />
                        <flux:input wire:model.live="quantity" type="number" min="1" :max="$product->stock" class="w-24 text-center" data-test="quantity" />
                        <flux:button icon="plus" wire:click="increment" :aria-label="__('Increase quantity')" data-test="increment" />
                    </div>
                    <flux:description>{{ __('Minimum 1, maximum :max (current stock)', ['max' => $product->stock]) }}</flux:description>
                    <flux:error name="quantity" />
                </flux:field>

                <div class="flex items-baseline justify-between py-2">
                    <flux:text>{{ __('Subtotal') }}</flux:text>
                    <span class="text-xl font-semibold" data-test="subtotal">{{ config('app.seo.currency_symbol') }}{{ number_format($this->subtotal, 2) }}</span>
                </div>

                <flux:button type="submit" variant="primary" data-test="add-to-cart-button">{{ __('Add to cart') }}</flux:button>
            </form>
        </div>
    </div>

    <flux:separator />

    <section class="flex flex-col gap-4">
        <flux:heading size="lg" level="2">{{ __('Products') }}</flux:heading>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
            @foreach ($this->products as $listedProduct)
                <x-product-card :product="$listedProduct" wire:key="listed-product-{{ $listedProduct->id }}" />
            @endforeach
        </div>
    </section>
</div>
