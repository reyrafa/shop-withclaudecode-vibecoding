<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\Actions\OrderTransitionActions;
use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function afterSave(): void
    {
        $this->getRecord()->recalculateTotals();
    }

    protected function getHeaderActions(): array
    {
        return [
            ...OrderTransitionActions::make(),
            DeleteAction::make(),
        ];
    }
}
