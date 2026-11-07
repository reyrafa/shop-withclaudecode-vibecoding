<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Colors\Color;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('price')->formatStateUsing(fn($state) => '₱' . number_format($state, 2))->sortable(),
                TextColumn::make('stock')->sortable()->color(fn($state) => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('category.name')->badge()
                    ->color(fn(string $state) => [
                        Color::Blue,
                        Color::Green,
                        Color::Amber,
                        Color::Rose,
                        Color::Purple,
                        Color::Cyan,
                        Color::Orange,
                        Color::Teal,
                    ][crc32($state) % 8]),
                TextColumn::make('created_at'),
                TextColumn::make('updated_at'),
            ])
            ->filters([
                TernaryFilter::make('in_stock')
                    ->label('Stock')
                    ->trueLabel('In Stock')
                    ->falseLabel('Out Of Stock')
                    ->queries(
                        true: fn(Builder $query) => $query->where('stock', '>', 0),
                        false: fn(Builder $query) => $query->where('stock', '<=', 0),
                        blank: fn(Builder $query) => $query,
                    ),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                    ViewAction::make(),
                ]),

            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),

                ]),

            ]);
    }
}
