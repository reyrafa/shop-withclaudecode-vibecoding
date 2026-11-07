<?php

use App\Models\Order;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Order confirmation')] class extends Component {
    public Order $order;

    public function mount(Order $order): void
    {
        abort_unless($order->user_id === auth()->id(), 403);

        $this->order = $order->load('items');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6" data-test="order-confirmation">
    <div class="flex flex-col gap-2">
        <flux:heading size="xl" level="1">{{ __('Thank you for your order!') }}</flux:heading>
        <div class="flex items-center gap-2">
            <flux:text data-test="order-number">{{ $order->order_number }}</flux:text>
            <flux:badge size="sm" :color="$order->status->getColor()">{{ $order->status->getLabel() }}</flux:badge>
        </div>
    </div>

    <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
        <section aria-label="{{ __('Order items') }}" class="flex min-w-0 flex-1 flex-col divide-y divide-neutral-200 rounded-xl border border-neutral-200 dark:divide-neutral-700 dark:border-neutral-700">
            @foreach ($order->items as $item)
                <div class="flex items-center justify-between gap-4 p-5" wire:key="order-item-{{ $item->id }}">
                    <div class="flex flex-col">
                        <flux:heading>{{ $item->product_name }}</flux:heading>
                        <flux:text class="text-sm">{{ $item->quantity }} × {{ config('app.seo.currency_symbol') }}{{ number_format((float) $item->unit_price, 2) }}</flux:text>
                    </div>
                    <span class="font-semibold">{{ config('app.seo.currency_symbol') }}{{ number_format((float) $item->line_total, 2) }}</span>
                </div>
            @endforeach
        </section>

        <aside class="flex w-full flex-col gap-4 rounded-xl border border-neutral-200 p-6 lg:max-w-sm dark:border-neutral-700">
            <flux:heading size="lg" level="2">{{ __('Shipping to') }}</flux:heading>
            <div>
                <flux:text>{{ $order->shipping_name }}</flux:text>
                <flux:text class="whitespace-pre-line">{{ $order->shipping_address }}</flux:text>
            </div>

            <flux:separator />

            <div class="flex justify-between">
                <flux:text>{{ __('Subtotal') }}</flux:text>
                <span>{{ config('app.seo.currency_symbol') }}{{ number_format((float) $order->subtotal, 2) }}</span>
            </div>
            @if ((float) $order->discount > 0)
                <div class="flex justify-between text-green-600 dark:text-green-400">
                    <flux:text>{{ __('Discount') }}</flux:text>
                    <span>-{{ config('app.seo.currency_symbol') }}{{ number_format((float) $order->discount, 2) }}</span>
                </div>
            @endif
            <div class="flex items-baseline justify-between">
                <span class="font-medium">{{ __('Total') }}</span>
                <span class="text-2xl font-semibold" data-test="order-total">{{ config('app.seo.currency_symbol') }}{{ number_format((float) $order->total, 2) }}</span>
            </div>

            <flux:button :href="route('dashboard')" variant="primary" wire:navigate>{{ __('Continue shopping') }}</flux:button>
        </aside>
    </div>
</div>
