<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use DomainException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Livewire\Component;

class OrderTransitionActions
{
    /**
     * One confirmable action per order status move, each shown only when the order's status allows it.
     *
     * @return array<int, Action>
     */
    public static function make(): array
    {
        return [
            self::transition('markAsPaid', 'Mark as paid', OrderStatus::Paid, 'success', Heroicon::OutlinedBanknotes),
            self::transition('ship', 'Ship', OrderStatus::Shipped, 'warning', Heroicon::OutlinedTruck),
            self::transition('markAsDelivered', 'Mark as delivered', OrderStatus::Delivered, 'success', Heroicon::OutlinedCheckCircle),
            self::transition('cancel', 'Cancel', OrderStatus::Cancelled, 'danger', Heroicon::OutlinedXCircle),
        ];
    }

    private static function transition(string $name, string $label, OrderStatus $target, string $color, Heroicon $icon): Action
    {
        return Action::make($name)
            ->label($label)
            ->color($color)
            ->icon($icon)
            ->requiresConfirmation()
            ->visible(fn (Order $record): bool => $record->status->canMoveTo($target))
            ->action(function (Order $record, Component $livewire, Action $action) use ($target): void {
                try {
                    $record->moveTo($target);
                } catch (DomainException $exception) {
                    Notification::make()
                        ->danger()
                        ->title('Order could not be updated')
                        ->body($exception->getMessage())
                        ->send();

                    $action->halt();

                    return;
                }

                $action->success();

                if (method_exists($livewire, 'refreshFormData')) {
                    $livewire->refreshFormData(['status']);
                }
            })
            ->successNotificationTitle("Order marked as {$target->value}");
    }
}
