<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn (): bool => $this->record->id === Auth::id())
                ->requiresConfirmation(),
        ];
    }

    protected function afterSave(): void
    {
        $role = match (true) {
            $this->record->hasRole('Admin')  => 'admin',
            $this->record->hasRole('Seller') => 'seller',
            default                          => 'customer',
        };

        $this->record->updateQuietly(['role' => $role]);
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('User Updated')
            ->body('User profile and role assignments have been saved.');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
