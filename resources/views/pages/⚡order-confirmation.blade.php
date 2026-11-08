<?php

use App\Models\Order;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Order confirmation')] class extends Component {
    public Order $order;

    public function mount(Order $order): void
    {
        abort_unless($order->user_id === auth()->id(), 403);

        $this->order = $order->load('items.product');
    }
}; ?>

@php($currency = config('app.seo.currency_symbol'))

<div class="mx-auto flex w-full max-w-2xl flex-col gap-7" data-test="order-confirmation">
    <section class="flex flex-col items-center gap-3 text-center">
        <div class="flex size-16 items-center justify-center rounded-full bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400">
            <flux:icon name="check" class="size-8" />
        </div>
        <h1 class="text-2xl font-medium text-zinc-900 sm:text-3xl dark:text-white">{{ __('Thank you, your order is confirmed') }}</h1>
        <flux:text>
            {{ __('Order') }} <span data-test="order-number">#{{ $order->order_number }}</span> · {{ __('placed :time', ['time' => $order->created_at->diffForHumans()]) }}
        </flux:text>
    </section>

    <section aria-label="{{ __('Order summary') }}" class="rounded-xl border border-neutral-200 dark:border-neutral-700">
        <div class="flex items-center justify-between gap-4 border-b border-neutral-200 p-5 dark:border-neutral-700">
            <flux:heading size="lg" level="2">{{ __('Order summary') }}</flux:heading>
            <flux:badge size="sm" :color="$order->status->getColor()">{{ $order->status->getLabel() }}</flux:badge>
        </div>

        <div class="divide-y divide-neutral-200 dark:divide-neutral-700">
            @foreach ($order->items as $item)
                <div class="flex items-center gap-4 p-5" wire:key="order-item-{{ $item->id }}">
                    <div class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-zinc-100 text-zinc-400 dark:bg-zinc-800">
                        @if ($item->product?->image_url)
                            <img src="{{ $item->product->image_url }}" alt="{{ $item->product_name }}" class="size-full object-cover" loading="lazy" />
                        @else
                            <flux:icon name="chart-bar" class="size-6" />
                        @endif
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col">
                        <span class="truncate font-medium">{{ $item->product_name }}</span>
                        <flux:text class="text-sm">{{ $item->quantity }} × {{ $currency }}{{ number_format((float) $item->unit_price, 2) }}</flux:text>
                    </div>
                    <span class="font-semibold">{{ $currency }}{{ number_format((float) $item->line_total, 2) }}</span>
                </div>
            @endforeach
        </div>

        <div class="flex flex-col gap-3 border-t border-neutral-200 p-5 dark:border-neutral-700">
            <div class="flex justify-between">
                <flux:text>{{ __('Subtotal') }}</flux:text>
                <span>{{ $currency }}{{ number_format((float) $order->subtotal, 2) }}</span>
            </div>
            @if ((float) $order->discount > 0)
                <div class="flex justify-between text-green-600 dark:text-green-400">
                    <span>{{ __('Discount') }}</span>
                    <span>-{{ $currency }}{{ number_format((float) $order->discount, 2) }}</span>
                </div>
            @endif
            <div class="flex items-baseline justify-between">
                <span class="font-medium">{{ __('Total') }}</span>
                <span class="text-[22px] font-semibold" data-test="order-total">{{ $currency }}{{ number_format((float) $order->total, 2) }}</span>
            </div>
        </div>

        <div class="flex flex-col gap-1 border-t border-neutral-200 p-5 dark:border-neutral-700" data-test="shipping-details">
            <flux:heading level="2">{{ __('Shipping to') }}</flux:heading>
            <flux:text>{{ $order->shipping_name }}</flux:text>
            <flux:text class="whitespace-pre-line">{{ $order->shipping_address }}</flux:text>
        </div>
    </section>

    <section
        class="flex flex-col gap-4 rounded-xl border border-neutral-200 bg-zinc-50 p-5 dark:border-neutral-700 dark:bg-zinc-900"
        data-test="redirect-card"
        x-data="{
            total: 5,
            remaining: 5,
            url: @js(route('dashboard')),
            timer: null,
            init() {
                this.timer = setInterval(() => {
                    this.remaining = Math.max(0, this.remaining - 1);
                    if (this.remaining === 0) {
                        clearInterval(this.timer);
                        window.Livewire ? Livewire.navigate(this.url) : (window.location = this.url);
                    }
                }, 1000);
            },
            destroy() { clearInterval(this.timer); },
        }"
    >
        <p class="text-center text-sm text-zinc-600 dark:text-zinc-400" aria-live="off">
            {{ __('Taking you back to the Dashboard in') }} <strong class="text-zinc-900 dark:text-white" x-text="remaining">5</strong> {{ __('seconds…') }}
        </p>
        <div
            class="h-1.5 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700"
            role="progressbar"
            aria-label="{{ __('Redirect countdown') }}"
            aria-valuemin="0"
            aria-valuemax="5"
            aria-valuenow="0"
            x-bind:aria-valuenow="total - remaining"
        >
            <div class="h-full w-0 rounded-full bg-zinc-900 transition-all duration-1000 ease-linear dark:bg-white" x-bind:style="{ width: ((total - remaining) / total * 100) + '%' }"></div>
        </div>
        <flux:button :href="route('dashboard')" variant="primary" class="h-12 w-full" wire:navigate data-test="go-to-dashboard">{{ __('Go to Dashboard now') }}</flux:button>
    </section>
</div>
