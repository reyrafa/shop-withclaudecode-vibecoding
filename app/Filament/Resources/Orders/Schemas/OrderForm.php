<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('Customer')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (?int $state, Get $get, Set $set): void {
                        if (filled($get('shipping_name')) || $state === null) {
                            return;
                        }

                        $set('shipping_name', User::find($state)?->name);
                    }),
                Select::make('status')
                    ->options(OrderStatus::class)
                    ->default(OrderStatus::Pending)
                    ->disabled()
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('shipping_name')
                    ->required()
                    ->maxLength(255),
                Textarea::make('shipping_address')
                    ->required()
                    ->maxLength(1000)
                    ->columnSpanFull(),
                Repeater::make('items')
                    ->relationship()
                    ->columns(3)
                    ->columnSpanFull()
                    ->disabled(fn (string $operation, ?Order $record): bool => $operation !== 'create' && $record?->status !== OrderStatus::Pending)
                    ->defaultItems(1)
                    ->minItems(1)
                    ->schema([
                        Select::make('product_id')
                            ->label('Product')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->distinct()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                            ->live()
                            ->afterStateUpdated(function (?int $state, Set $set): void {
                                if ($state !== null) {
                                    $set('unit_price', Product::find($state)?->price);
                                }
                            }),
                        TextInput::make('quantity')
                            ->required()
                            ->integer()
                            ->minValue(1)
                            ->default(1),
                        TextInput::make('unit_price')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->prefix('₱'),
                    ])
                    ->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => self::withItemSnapshot($data))
                    ->mutateRelationshipDataBeforeSaveUsing(fn (array $data): array => self::withItemSnapshot($data)),
            ]);
    }

    /**
     * Add the product name snapshot and line total to an order item's data.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function withItemSnapshot(array $data): array
    {
        $data['product_name'] = Product::findOrFail($data['product_id'])->name;
        $data['line_total'] = round((float) $data['unit_price'] * (int) $data['quantity'], 2);

        return $data;
    }
}
