<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Category;
use App\Models\Supplier;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Livewire\Component;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('category_id')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->default(function (Component $livewire): ?int {
                        if ($livewire instanceof RelationManager && $livewire->getOwnerRecord() instanceof Category) {
                            return $livewire->getOwnerRecord()->getKey();
                        }

                        $categoryId = request()->integer('category_id');

                        return $categoryId > 0 && Category::whereKey($categoryId)->exists() ? $categoryId : null;
                    })
                    ->disabled(fn (Component $livewire): bool => $livewire instanceof RelationManager
                        && $livewire->getOwnerRecord() instanceof Category)
                    ->dehydrated(),
                Select::make('supplier_id')
                    ->relationship('supplier', 'name')
                    ->searchable()
                    ->preload()
                    ->default(function (Component $livewire): ?int {
                        if ($livewire instanceof RelationManager && $livewire->getOwnerRecord() instanceof Supplier) {
                            return $livewire->getOwnerRecord()->getKey();
                        }

                        $supplierId = request()->integer('supplier_id');

                        return $supplierId > 0 && Supplier::whereKey($supplierId)->exists() ? $supplierId : null;
                    }),
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(99999999.99)
                    ->prefix('₱'),
                TextInput::make('stock')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->default(0),
                Textarea::make('description')
                    ->maxLength(2000)
                    ->columnSpanFull(),
                SpatieMediaLibraryFileUpload::make('images')
                    ->collection('products')
                    ->visibility('public')
                    ->conversion('thumb')
                    ->multiple()
                    ->reorderable()
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png'])
                    ->maxSize(5120)
                    ->columnSpanFull(),
                Toggle::make('is_available')
                    ->default(true),
            ]);
    }
}
