<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Customer')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('user.name')
                            ->label('Customer'),
                        TextEntry::make('user.email')
                            ->label('Email'),
                        TextEntry::make('shipping_name'),
                        TextEntry::make('shipping_address'),
                    ]),
                Section::make('Items')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->schema([
                                Grid::make(4)->schema([
                                    TextEntry::make('product_name')
                                        ->label('Product'),
                                    TextEntry::make('quantity'),
                                    TextEntry::make('unit_price')
                                        ->money('PHP'),
                                    TextEntry::make('line_total')
                                        ->money('PHP'),
                                ]),
                            ]),
                    ]),
                Section::make('Coupon')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('coupon.code')
                            ->label('Coupon')
                            ->placeholder('None'),
                        TextEntry::make('discount')
                            ->money('PHP'),
                    ]),
                Section::make('Totals')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('subtotal')
                            ->money('PHP'),
                        TextEntry::make('discount')
                            ->money('PHP'),
                        TextEntry::make('total')
                            ->money('PHP'),
                        TextEntry::make('status')
                            ->badge(),
                        TextEntry::make('placed_at')
                            ->dateTime()
                            ->placeholder('-'),
                    ]),
            ]);
    }
}
