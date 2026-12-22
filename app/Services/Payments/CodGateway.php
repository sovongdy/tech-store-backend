<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Order;
use App\Models\Payment;

class CodGateway implements PaymentGatewayInterface
{
    public function initiatePayment(Order $order): array
    {
        $tranId = 'COD-' . $order->order_number;

        $payment = Payment::create([
            'order_id'       => $order->id,
            'provider'       => 'cod',
            'transaction_id' => $tranId,
            'amount'         => $order->total_amount,
            'currency'       => 'USD',
            'status'         => 'pending',
            'payload'        => ['note' => 'Collect cash upon delivery'],
        ]);

        // Move order directly to processing so seller can ship it
        $order->update(['status' => 'processing']);

        return [
            'payment_id'     => $payment->id,
            'provider'       => 'cod',
            'transaction_id' => $tranId,
            'amount'         => (float) $order->total_amount,
            'currency'       => 'USD',
            'status'         => 'pending',
            'order_status'   => 'processing',
        ];
    }

    public function handleWebhook(array $data): bool
    {
        return true;
    }
}