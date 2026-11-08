<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Livewire\Component;

class OrderCouponActions
{
    /**
     * Apply and remove coupon actions, shown only while the order is pending.
     *
     * @return array<int, Action>
     */
    public static function make(): array
    {
        return [
            Action::make('applyCoupon')
                ->label('Apply coupon')
                ->icon(Heroicon::OutlinedTicket)
                ->color('info')
                ->visible(fn (Order $record): bool => $record->status === OrderStatus::Pending)
                ->schema([
                    Select::make('coupon_id')
                        ->label('Coupon')
                        ->options(fn (): array => Coupon::query()->redeemable()->orderBy('code')->pluck('code', 'id')->all())
                        ->searchable()
                        ->required(),
                ])
                ->action(function (array $data, Order $record, Component $livewire, Action $action): void {
                    try {
                        $record->applyCoupon(Coupon::findOrFail($data['coupon_id']));
                    } catch (DomainException $exception) {
                        self::fail($exception, $action);

                        return;
                    }

                    $action->success();
                    self::refresh($livewire);
                })
                ->successNotificationTitle('Coupon applied'),
            Action::make('removeCoupon')
                ->label('Remove coupon')
                ->icon(Heroicon::OutlinedXMark)
                ->color('gray')
                ->requiresConfirmation()
                ->visible(fn (Order $record): bool => $record->status === OrderStatus::Pending && $record->coupon_id !== null)
                ->action(function (Order $record, Component $livewire, Action $action): void {
                    try {
                        $record->removeCoupon();
                    } catch (DomainException $exception) {
                        self::fail($exception, $action);

                        return;
                    }

                    $action->success();
                    self::refresh($livewire);
                })
                ->successNotificationTitle('Coupon removed'),
        ];
    }

    private static function fail(DomainException $exception, Action $action): void
    {
        Notification::make()
            ->danger()
            ->title('Coupon could not be changed')
            ->body($exception->getMessage())
            ->send();

        $action->halt();
    }

    private static function refresh(Component $livewire): void
    {
        if (method_exists($livewire, 'refreshFormData')) {
            $livewire->refreshFormData(['discount', 'subtotal', 'total', 'coupon_id']);
        }
    }
}
