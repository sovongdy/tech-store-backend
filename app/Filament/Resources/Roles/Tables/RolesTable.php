<?php

namespace App\Filament\Resources\Roles\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Notifications\Notification;
use Spatie\Permission\Models\Role;
use Filament\Tables\Table;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->striped()
            ->columns([
                TextColumn::make('name')
                    ->label('Role')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Admin'    => 'danger',
                        'Seller'   => 'info',
                        'Customer' => 'gray',
                        default    => 'primary',
                    }),

                TextColumn::make('permissions_count')
                    ->label('Permissions')
                    ->counts('permissions')
                    ->badge()
                    ->color('success')
                    ->suffix(' ticked'),

                TextColumn::make('users_count')
                    ->label('Assigned Users')
                    ->counts('users')
                    ->sortable(),

                TextColumn::make('updated_at')
                    ->label('Last Updated')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Permissions'),

                DeleteAction::make()
                    ->hidden(fn (Role $record): bool => $record->name === 'Admin')
                    ->requiresConfirmation()
                    ->modalHeading('Delete Role')
                    ->modalDescription('Users assigned only to this role will lose its permissions.')
                    ->successNotification(
                        Notification::make()
                            ->success()
                            ->title('Role Deleted')
                            ->body('The role has been removed.')
                    ),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->requiresConfirmation(),
                ]),
            ]);
    }
}
