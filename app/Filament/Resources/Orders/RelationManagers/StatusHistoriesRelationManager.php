<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StatusHistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'statusHistories';

    protected static ?string $title = 'Status history';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('user'))
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('from_status')
                    ->label('From')
                    ->badge()
                    ->placeholder('New order'),
                TextColumn::make('to_status')
                    ->label('To')
                    ->badge(),
                TextColumn::make('user.name')
                    ->label('Changed by')
                    ->placeholder('System'),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated(false);
    }
}
