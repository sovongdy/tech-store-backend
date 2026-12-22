<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Order;
use App\Models\Payment;

class PayWayGateway implements PaymentGatewayInterface
{
    public function initiatePayment(Order $order): array
    {
        $reqTime = now()->format('YmdHis');
        $merchantId = config('services.payway.merchant_id', 'SANDBOX_MERCHANT');
        $apiKey = config('services.payway.api_key', 'sandbox_secret_key');
        $tranId = 'TXN-' . $order->order_number . '-' . rand(100, 999);
        $amount = number_format((float) $order->total_amount, 2, '.', '');

        // HMAC-SHA512 signature matching ABA PayWay specification
        $hashString = $reqTime . $merchantId . $tranId . $amount;
        $hash = base64_encode(hash_hmac('sha512', $hashString, $apiKey, true));

        // Simulated EMVCo KHQR string for mobile QR rendering
        $khqrString = "00020101021229370016abaakhppxxx@abaa0109000123456520459995303840540{$amount}5802KH5910TECH STORE6010PHNOM PENH62170113{$tranId}6304";

        $payment = Payment::create([
            'order_id'       => $order->id,
            'provider'       => 'aba_payway',
            'transaction_id' => $tranId,
            'amount'         => $order->total_amount,
            'currency'       => 'USD',
            'status'         => 'pending',
            'payload'        => [
                'req_time'  => $reqTime,
                'hash'      => $hash,
                'qr_string' => $khqrString,
            ],
        ]);

        return [
            'payment_id'      => $payment->id,
            'provider'        => 'aba_payway',
            'transaction_id'  => $tranId,
            'amount'          => (float) $amount,
            'currency'        => 'USD',
            'status'          => 'pending',
            'qr_string'       => $khqrString,
            'abapay_deeplink' => "abapay://pay?tran_id={$tranId}&amount={$amount}",
            'hash'            => $hash,
            'req_time'        => $reqTime,
        ];
    }

    public function handleWebhook(array $data): bool
    {
        $tranId = $data['tran_id'] ?? null;
        $payment = Payment::where('transaction_id', $tranId)->firstOrFail();

        // Idempotency guard: ignore duplicate webhook calls
        if ($payment->status === 'completed') {
            return true;
        }

        // Status '0' indicates approved transaction in PayWay
        if (($data['status'] ?? null) === 0 || ($data['status'] ?? null) === '0') {
            $payment->update([
                'status'  => 'completed',
                'payload' => array_merge($payment->payload ?? [], ['webhook' => $data]),
                'paid_at' => now(),
            ]);

            $payment->order()->update(['status' => 'paid']);

            return true;
        }

        $payment->update([
            'status'  => 'failed',
            'payload' => array_merge($payment->payload ?? [], ['webhook' => $data]),
        ]);

        return false;
    }
}