<?php

namespace App\Filament\Resources\Orders\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\Action;
use App\Models\Order;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->striped()
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order_number')
                    ->label('Order #')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable()
                    ->copyMessage('Order number copied')
                    ->description(fn (Order $record): string => $record->items()->count() . ' item(s)'),

                TextColumn::make('user.name')
                    ->label('Customer')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Order $record): string => $record->contact_phone ?? $record->user?->email ?? ''),

                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('USD')
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('payment.provider')
                    ->label('Gateway')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'aba_payway' => 'ABA PayWay',
                        'stripe'     => 'Stripe',
                        'cod'        => 'Cash on Delivery',
                        default      => 'Unpaid',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'aba_payway' => 'info',
                        'stripe'     => 'primary',
                        'cod'        => 'warning',
                        default      => 'gray',
                    })
                    ->default('Unpaid'),

                TextColumn::make('payment.status')
                    ->label('Payment')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'completed' => 'success',
                        'pending'   => 'warning',
                        'failed'    => 'danger',
                        default     => 'gray',
                    })
                    ->default('unpaid'),

                TextColumn::make('status')
                    ->label('Order Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending'    => 'warning',
                        'paid'       => 'success',
                        'processing' => 'info',
                        'shipped'    => 'primary',
                        'completed'  => 'success',
                        'cancelled'  => 'danger',
                        default      => 'gray',
                    }),

                TextColumn::make('created_at')
                    ->label('Placed')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Order Status')
                    ->options([
                        'pending'    => 'Pending Payment',
                        'paid'       => 'Paid',
                        'processing' => 'Processing',
                        'shipped'    => 'Shipped',
                        'completed'  => 'Completed',
                        'cancelled'  => 'Cancelled',
                    ]),
                SelectFilter::make('payment_provider')
                    ->label('Payment Method')
                    ->relationship('payment', 'provider'),
            ])
            ->recordActions([
                Action::make('advanceStatus')
                    ->label(fn (Order $record): string => match ($record->status) {
                        'paid'       => 'Process',
                        'processing' => 'Ship',
                        'shipped'    => 'Complete',
                        default      => 'Advance',
                    })
                    ->icon('heroicon-m-arrow-right-circle')
                    ->color('success')
                    ->visible(fn (Order $record): bool => in_array($record->status, ['paid', 'processing', 'shipped']))
                    ->requiresConfirmation()
                    ->modalHeading('Advance Order Fulfillment')
                    ->modalDescription(fn (Order $record): string => "Move order {$record->order_number} to the next fulfillment stage?")
                    ->action(function (Order $record): void {
                        $nextStatus = match ($record->status) {
                            'paid'       => 'processing',
                            'processing' => 'shipped',
                            'shipped'    => 'completed',
                            default      => $record->status,
                        };

                        $record->update(['status' => $nextStatus]);

                        Notification::make()
                            ->success()
                            ->title('Order Status Updated')
                            ->body("Order {$record->order_number} is now marked as {$nextStatus}.")
                            ->send();
                    }),

                EditAction::make()
                    ->label('Manage'),

                DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Delete Order')
                    ->modalDescription('Are you sure you want to permanently delete this order record? This action cannot be undone.')
                    ->modalSubmitActionLabel('Yes, delete order')
                    ->successNotification(
                        Notification::make()
                            ->success()
                            ->title('Order Deleted')
                            ->body('The order record has been permanently removed.')
                    ),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->requiresConfirmation()
                        ->modalHeading('Delete Selected Orders')
                        ->modalDescription('Are you sure you want to permanently delete all selected orders?')
                        ->successNotificationTitle('Selected orders deleted'),
                ]),
            ]);
    }
}
