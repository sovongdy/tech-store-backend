<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->requiresConfirmation()
                ->modalHeading('Delete Product')
                ->modalDescription('Are you sure you want to delete this product? All variants and images will be removed.')
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title('Product Deleted')
                        ->body('The product has been removed.')
                ),
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->requiresConfirmation()
            ->modalHeading('Save Product Changes')
            ->modalDescription('Confirm saving these updates to the live store catalog?')
            ->modalSubmitActionLabel('Yes, save changes');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Changes Saved')
            ->body('Product details have been updated successfully.');
    }
}