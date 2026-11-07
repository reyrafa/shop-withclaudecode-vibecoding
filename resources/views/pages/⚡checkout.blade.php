<?php

use App\Actions\PlaceOrder;
use App\Concerns\InteractsWithSessionCart;
use App\Models\Coupon;
use App\Models\Order;
use Flux\Flux;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Checkout')] class extends Component {
    use InteractsWithSessionCart;

    #[Validate('required|string|max:255')]
    public string $shippingName = '';

    #[Validate('required|string|max:1000')]
    public string $shippingAddress = '';

    public string $couponCode = '';

    public ?int $couponId = null;

    public function mount(): void
    {
        if ($this->lines->isEmpty()) {
            $this->redirectRoute('cart', navigate: true);

            return;
        }

        $this->shippingName = (string) auth()->user()->name;
    }

    #[Computed]
    public function coupon(): ?Coupon
    {
        $coupon = $this->couponId === null ? null : Coupon::find($this->couponId);

        return $coupon?->isRedeemable() ? $coupon : null;
    }

    #[Computed]
    public function discount(): string
    {
        return $this->coupon === null
            ? '0.00'
            : Order::cappedDiscount((string) $this->coupon->discount, $this->total);
    }

    #[Computed]
    public function grandTotal(): string
    {
        return bcsub($this->total, $this->discount, 2);
    }

    public function applyCoupon(): void
    {
        $this->resetErrorBag('couponCode');

        $coupon = Coupon::query()->redeemable()->where('code', trim($this->couponCode))->first();

        if ($coupon === null) {
            $this->couponId = null;
            $this->addError('couponCode', __('This coupon is invalid or has expired.'));

            return;
        }

        $this->couponId = $coupon->id;
        $this->couponCode = $coupon->code;
        unset($this->coupon, $this->discount, $this->grandTotal);
    }

    public function removeCoupon(): void
    {
        $this->couponId = null;
        $this->couponCode = '';
        unset($this->coupon, $this->discount, $this->grandTotal);
    }

    public function placeOrder(PlaceOrder $placeOrder): void
    {
        $this->validate();

        $cart = $this->lines->mapWithKeys(fn (array $line): array => [$line['product']->id => $line['quantity']])->all();

        try {
            $order = $placeOrder->handle(
                auth()->user(),
                $cart,
                $this->shippingName,
                $this->shippingAddress,
                $this->coupon?->code,
            );
        } catch (ValidationException $exception) {
            $this->addError('items', $exception->errors()['items'][0] ?? $exception->getMessage());

            if (isset($exception->errors()['coupon_code'])) {
                $this->couponId = null;
                $this->addError('couponCode', $exception->errors()['coupon_code'][0]);
            }

            unset($this->lines, $this->pieces, $this->total);

            return;
        }

        session()->forget('cart');

        Flux::toast(variant: 'success', text: __('Order :number placed.', ['number' => $order->order_number]));

        $this->redirectRoute('orders.show', $order, navigate: true);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6" data-test="checkout">
    <div class="flex flex-col gap-2">
        <div>
            <flux:button :href="route('cart')" variant="ghost" icon="arrow-left" wire:navigate>
                {{ __('Back to cart') }}
            </flux:button>
        </div>
        <flux:heading size="xl" level="1">{{ __('Checkout') }}</flux:heading>
    </div>

    @error('items')
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" data-test="checkout-error" />
    @enderror

    <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
        <form wire:submit="placeOrder" class="flex min-w-0 flex-1 flex-col gap-6 rounded-xl border border-neutral-200 p-6 dark:border-neutral-700">
            <flux:heading size="lg" level="2">{{ __('Shipping details') }}</flux:heading>

            <flux:input wire:model="shippingName" :label="__('Full name')" required data-test="shipping-name" />
            <flux:textarea wire:model="shippingAddress" :label="__('Shipping address')" rows="4" required data-test="shipping-address" />

            <div class="flex flex-col gap-2">
                <flux:label>{{ __('Coupon code') }}</flux:label>
                <div class="flex gap-2">
                    <flux:input wire:model="couponCode" :disabled="$this->coupon !== null" class="flex-1" data-test="coupon-code" />
                    @if ($this->coupon)
                        <flux:button type="button" wire:click="removeCoupon" data-test="remove-coupon">{{ __('Remove') }}</flux:button>
                    @else
                        <flux:button type="button" wire:click="applyCoupon" data-test="apply-coupon">{{ __('Apply') }}</flux:button>
                    @endif
                </div>
                <flux:error name="couponCode" />
            </div>

            <flux:button type="submit" variant="primary" data-test="place-order">{{ __('Place order') }}</flux:button>
        </form>

        <aside aria-label="{{ __('Order summary') }}" class="flex w-full flex-col gap-4 rounded-xl border border-neutral-200 p-6 lg:max-w-sm dark:border-neutral-700">
            <flux:heading size="lg" level="2">{{ __('Order summary') }}</flux:heading>

            <ul class="flex flex-col gap-2">
                @foreach ($this->lines as $line)
                    <li class="flex justify-between gap-4" wire:key="checkout-line-{{ $line['product']->id }}">
                        <flux:text>{{ $line['product']->name }} × {{ $line['quantity'] }}</flux:text>
                        <span>{{ config('app.seo.currency_symbol') }}{{ number_format((float) $line['lineTotal'], 2) }}</span>
                    </li>
                @endforeach
            </ul>

            <flux:separator />

            <div class="flex justify-between">
                <flux:text>{{ __('Subtotal') }}</flux:text>
                <span data-test="checkout-subtotal">{{ config('app.seo.currency_symbol') }}{{ number_format((float) $this->total, 2) }}</span>
            </div>
            @if ($this->coupon)
                <div class="flex justify-between text-green-600 dark:text-green-400">
                    <flux:text>{{ __('Discount (:code)', ['code' => $this->coupon->code]) }}</flux:text>
                    <span data-test="checkout-discount">-{{ config('app.seo.currency_symbol') }}{{ number_format((float) $this->discount, 2) }}</span>
                </div>
            @endif

            <flux:separator />

            <div class="flex items-baseline justify-between">
                <span class="font-medium">{{ __('Total') }}</span>
                <span class="text-2xl font-semibold" data-test="checkout-total">{{ config('app.seo.currency_symbol') }}{{ number_format((float) $this->grandTotal, 2) }}</span>
            </div>
        </aside>
    </div>
</div>
