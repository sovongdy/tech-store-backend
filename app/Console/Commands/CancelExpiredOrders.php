<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CancelExpiredOrders extends Command
{
    protected $signature = 'orders:cancel-expired {--minutes=30 : Minutes before pending order expires}';

    protected $description = 'Cancel unpaid pending orders past expiration and restore variant stock';

    public function handle(): int
    {
        $cutoff = now()->subMinutes((int) $this->option('minutes'));

        $expiredOrders = Order::with(['items', 'payment'])
            ->where('status', 'pending')
            ->where('created_at', '<=', $cutoff)
            ->get();

        if ($expiredOrders->isEmpty()) {
            $this->info('No expired pending orders found.');
            return self::SUCCESS;
        }

        foreach ($expiredOrders as $order) {
            DB::transaction(function () use ($order) {
                foreach ($order->items as $item) {
                    ProductVariant::where('id', $item->product_variant_id)
                        ->lockForUpdate()
                        ->increment('stock_quantity', $item->quantity);
                }

                $order->update(['status' => 'cancelled']);

                if ($order->payment && $order->payment->status === 'pending') {
                    $order->payment->update(['status' => 'failed']);
                }
            });

            $this->line("Cancelled expired order: {$order->order_number}");
        }

        $this->info("Processed {$expiredOrders->count()} expired order(s).");

        return self::SUCCESS;
    }
}