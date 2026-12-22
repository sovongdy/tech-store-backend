<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Str;

class StripeGateway implements PaymentGatewayInterface
{
    public function initiatePayment(Order $order): array
    {
        $intentId = 'pi_' . Str::random(24);
        $clientSecret = $intentId . '_secret_' . Str::random(24);

        $payment = Payment::create([
            'order_id'       => $order->id,
            'provider'       => 'stripe',
            'transaction_id' => $intentId,
            'amount'         => $order->total_amount,
            'currency'       => 'USD',
            'status'         => 'pending',
            'payload'        => ['client_secret' => $clientSecret],
        ]);

        return [
            'payment_id'     => $payment->id,
            'provider'       => 'stripe',
            'transaction_id' => $intentId,
            'client_secret'  => $clientSecret,
            'amount'         => (float) $order->total_amount,
            'currency'       => 'USD',
            'status'         => 'pending',
        ];
    }

    public function handleWebhook(array $data): bool
    {
        $intentId = $data['transaction_id'] ?? ($data['data']['object']['id'] ?? null);
        $payment = Payment::where('transaction_id', $intentId)->firstOrFail();

        if ($payment->status === 'completed') {
            return true;
        }

        if (($data['type'] ?? null) === 'payment_intent.succeeded') {
            $payment->update([
                'status'  => 'completed',
                'payload' => array_merge($payment->payload ?? [], ['webhook' => $data]),
                'paid_at' => now(),
            ]);

            $payment->order()->update(['status' => 'paid']);

            return true;
        }

        $payment->update(['status' => 'failed']);

        return false;
    }
}