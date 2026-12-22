<?php

namespace App\Observers;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class OrderObserver
{
    /**
     * Trigger alert when a new order is placed.
     */
    public function created(Order $order): void
    {
        $recipients = User::whereIn('role', ['admin', 'seller'])->get();
        $customerName = $order->user?->name ?? 'A customer';
        $amount = number_format((float) $order->total_amount, 2);

        Notification::make()
            ->title('New Order Received!')
            ->icon('heroicon-o-shopping-bag')
            ->iconColor('warning')
            ->body("{$customerName} placed order **{$order->order_number}** totaling **\${$amount}**.")
            ->actions([
                Action::make('view')
                    ->label('View Order')
                    ->button()
                    ->url(OrderResource::getUrl('edit', ['record' => $order], panel: 'admin'))
                    ->markAsRead(),
            ])
            ->sendToDatabase($recipients);
    }

    /**
     * Trigger alert when payment webhook marks the order as paid.
     */
    public function updated(Order $order): void
    {
        if ($order->wasChanged('status') && $order->status === 'paid') {
            $recipients = User::whereIn('role', ['admin', 'seller'])->get();
            $amount = number_format((float) $order->total_amount, 2);

            Notification::make()
                ->title('Payment Confirmed!')
                ->icon('heroicon-o-check-circle')
                ->iconColor('success')
                ->body("Order **{$order->order_number}** (\${$amount}) is paid and ready for delivery.")
                ->actions([
                    Action::make('process')
                        ->label('Process Order')
                        ->button()
                        ->url(OrderResource::getUrl('edit', ['record' => $order], panel: 'admin'))
                        ->markAsRead(),
                ])
                ->sendToDatabase($recipients);
        }
    }
}
