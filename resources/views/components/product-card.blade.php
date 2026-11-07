@props(['product'])

@php
    $availability = $product->availability;
    $purchasable = $availability->isPurchasable();
@endphp

<{{ $purchasable ? 'a' : 'div' }}
    @if ($purchasable)
        href="{{ route('products.show', $product) }}" wire:navigate
    @else
        title="{{ __('Not available to buy') }}"
    @endif
    {{ $attributes->class([
        'flex flex-col overflow-hidden rounded-xl border border-neutral-200 bg-white dark:border-neutral-700 dark:bg-zinc-900',
        'transition hover:border-neutral-400 dark:hover:border-neutral-500' => $purchasable,
        'cursor-not-allowed opacity-50' => ! $purchasable,
    ]) }}
    data-test="product-card"
>
    <div class="aspect-video w-full bg-zinc-100 dark:bg-zinc-800">
        @if ($product->image_url)
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="size-full object-cover" loading="lazy" />
        @else
            <div class="flex size-full items-center justify-center text-zinc-400">
                <flux:icon name="chart-bar" class="size-10" data-test="image-placeholder" />
            </div>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-3 p-4">
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <flux:heading class="truncate">{{ $product->name }}</flux:heading>
                <flux:text class="truncate text-sm">{{ $product->category->name }}</flux:text>
            </div>
            <flux:badge size="sm" :color="$availability->color()">{{ $availability->label() }}</flux:badge>
        </div>

        <div class="flex items-end justify-between">
            <div class="text-lg font-semibold">{{ config('app.seo.currency_symbol') }}{{ number_format((float) $product->price, 2) }}</div>
            <flux:text class="text-sm">{{ __('Stock: :count', ['count' => $product->stock]) }}</flux:text>
        </div>
    </div>
</{{ $purchasable ? 'a' : 'div' }}>
