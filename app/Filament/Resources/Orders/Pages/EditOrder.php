<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('markShipped')
                ->label('Mark as Shipped')
                ->icon('heroicon-o-truck')
                ->color('info')
                ->visible(fn (): bool => in_array($this->record->status, ['paid', 'processing']))
                ->requiresConfirmation()
                ->modalHeading('Confirm Shipment')
                ->modalDescription("Mark order {$this->record->order_number} as shipped to the customer?")
                ->modalSubmitActionLabel('Yes, mark shipped')
                ->action(function (): void {
                    $this->record->update(['status' => 'shipped']);
                    $this->refreshFormData(['status']);

                    Notification::make()
                        ->success()
                        ->title('Order Shipped')
                        ->body("Order {$this->record->order_number} is now marked as shipped.")
                        ->send();
                }),

            Action::make('markCompleted')
                ->label('Mark as Completed')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn (): bool => $this->record->status === 'shipped')
                ->requiresConfirmation()
                ->modalHeading('Complete Order')
                ->modalDescription("Confirm that order {$this->record->order_number} has been delivered to the customer?")
                ->modalSubmitActionLabel('Yes, complete order')
                ->action(function (): void {
                    $this->record->update(['status' => 'completed']);
                    $this->refreshFormData(['status']);

                    Notification::make()
                        ->success()
                        ->title('Order Completed')
                        ->body("Order {$this->record->order_number} has been completed.")
                        ->send();
                }),

            DeleteAction::make()
                ->requiresConfirmation()
                ->modalHeading('Delete Order')
                ->modalDescription('Are you sure you want to permanently delete this order? This cannot be undone.')
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title('Order Deleted')
                        ->body('The order has been removed.')
                ),
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->requiresConfirmation()
            ->modalHeading('Save Order Changes')
            ->modalDescription('Are you sure you want to update this order status?')
            ->modalSubmitActionLabel('Yes, save changes');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Order Updated')
            ->body('Order status and details have been saved.');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
