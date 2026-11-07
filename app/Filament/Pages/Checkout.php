<?php

namespace App\Filament\Pages;

use App\Actions\PlaceOrder;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;

/**
 * @property-read Schema $form
 */
class Checkout extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.checkout';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    Section::make(__('Customer'))
                        ->columns(2)
                        ->schema([
                            Select::make('customer_id')
                                ->label(__('Customer'))
                                ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->required()
                                ->live()
                                ->afterStateUpdated(function (?int $state, Get $get, Set $set): void {
                                    if (filled($get('shipping_name')) || $state === null) {
                                        return;
                                    }

                                    $set('shipping_name', User::find($state)?->name);
                                }),
                            TextInput::make('shipping_name')
                                ->required()
                                ->maxLength(255),
                            Textarea::make('shipping_address')
                                ->required()
                                ->maxLength(1000)
                                ->columnSpanFull(),
                        ]),
                    Section::make(__('Items'))
                        ->schema([
                            Repeater::make('items')
                                ->hiddenLabel()
                                ->columns(2)
                                ->defaultItems(1)
                                ->minItems(1)
                                ->live()
                                ->schema([
                                    Select::make('product_id')
                                        ->label(__('Product'))
                                        ->options(fn (): array => Product::query()
                                            ->where('is_available', true)
                                            ->where('stock', '>', 0)
                                            ->orderBy('name')
                                            ->pluck('name', 'id')
                                            ->all())
                                        ->searchable()
                                        ->required()
                                        ->distinct()
                                        ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                        ->live(),
                                    TextInput::make('quantity')
                                        ->required()
                                        ->integer()
                                        ->minValue(1)
                                        ->maxValue(fn (Get $get): ?int => Product::find((int) $get('product_id'))?->stock)
                                        ->default(1)
                                        ->live(onBlur: true),
                                ]),
                        ]),
                    Section::make(__('Coupon and total'))
                        ->schema([
                            TextInput::make('coupon_code')
                                ->label(__('Coupon code'))
                                ->live(onBlur: true)
                                ->rules([
                                    fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                                        if (filled($value) && ! Coupon::query()->redeemable()->where('code', trim((string) $value))->exists()) {
                                            $fail(__('This coupon is invalid or has expired.'));
                                        }
                                    },
                                ]),
                            Text::make(fn (): string => __('Subtotal: :amount', ['amount' => Number::currency((float) $this->subtotal(), 'PHP')])),
                            Text::make(fn (): string => __('Discount: :amount', ['amount' => Number::currency((float) $this->discount(), 'PHP')])),
                            Text::make(fn (): string => __('Total: :amount', ['amount' => Number::currency((float) $this->total(), 'PHP')]))
                                ->weight('bold'),
                        ]),
                ])
                    ->livewireSubmitHandler('placeOrder')
                    ->footer([
                        Actions::make([
                            Action::make('placeOrder')
                                ->label(__('Place order'))
                                ->submit('placeOrder')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function placeOrder(PlaceOrder $placeOrder): void
    {
        $data = $this->form->getState();

        try {
            $order = $placeOrder->handle(
                User::findOrFail((int) $data['customer_id']),
                $this->lines($data['items'] ?? []),
                $data['shipping_name'],
                $data['shipping_address'],
                $data['coupon_code'] ?? null,
            );
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(
                collect($exception->errors())
                    ->mapWithKeys(fn (array $messages, string $key): array => ["data.{$key}" => $messages])
                    ->all(),
            );
        }

        Notification::make()
            ->success()
            ->title(__('Order :number placed', ['number' => $order->order_number]))
            ->send();

        $this->redirect(OrderResource::getUrl('edit', ['record' => $order]));
    }

    /**
     * @param  array<int|string, mixed>  $items
     * @return array<int|string, int>
     */
    private function lines(array $items): array
    {
        return collect($items)
            ->filter(fn (array $item): bool => filled($item['product_id'] ?? null))
            ->mapWithKeys(fn (array $item): array => [(int) $item['product_id'] => max(1, (int) ($item['quantity'] ?? 1))])
            ->all();
    }

    private function subtotal(): string
    {
        $lines = $this->lines($this->data['items'] ?? []);
        $products = Product::query()->whereKey(array_keys($lines))->pluck('price', 'id');

        return collect($lines)->reduce(
            fn (string $carry, int $quantity, int|string $productId): string => bcadd($carry, bcmul((string) ($products[$productId] ?? '0'), (string) $quantity, 2), 2),
            '0.00',
        );
    }

    private function discount(): string
    {
        $code = trim((string) ($this->data['coupon_code'] ?? ''));
        $coupon = $code === '' ? null : Coupon::query()->redeemable()->where('code', $code)->first();

        return $coupon === null ? '0.00' : Order::cappedDiscount((string) $coupon->discount, $this->subtotal());
    }

    private function total(): string
    {
        return bcsub($this->subtotal(), $this->discount(), 2);
    }
}
