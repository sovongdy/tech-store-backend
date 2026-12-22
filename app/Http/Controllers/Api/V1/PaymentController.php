<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\PaymentGatewayInterface;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\CodGateway;
use App\Services\Payments\PayWayGateway;
use App\Services\Payments\StripeGateway;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    use ApiResponse;

    /**
     * Initialize payment for a pending order using the selected gateway strategy.
     */
    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'provider' => ['required', 'in:aba_payway,stripe,cod'],
        ]);

        $order = Order::where('id', $validated['order_id'])
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if ($order->status !== 'pending') {
            return $this->error("Order is already {$order->status} and cannot be checked out.", 422);
        }

        $gateway = $this->resolveGateway($validated['provider']);
        $paymentData = $gateway->initiatePayment($order);

        return $this->success($paymentData, 'Payment initialized successfully');
    }

    /**
     * Poll payment and order status by transaction ID.
     */
    public function status(Request $request, string $transactionId): JsonResponse
    {
        $payment = Payment::with('order')
            ->where('transaction_id', $transactionId)
            ->whereHas('order', fn ($q) => $q->where('user_id', $request->user()->id))
            ->firstOrFail();

        return $this->success([
            'transaction_id' => $payment->transaction_id,
            'provider'       => $payment->provider,
            'payment_status' => $payment->status,
            'order_number'   => $payment->order->order_number,
            'order_status'   => $payment->order->status,
            'amount'         => (float) $payment->amount,
            'paid_at'        => $payment->paid_at,
        ], 'Payment status retrieved');
    }

    /**
     * Production webhook endpoint for ABA PayWay / Stripe callbacks.
     */
    public function webhook(Request $request, string $provider): JsonResponse
    {
        $gateway = $this->resolveGateway($provider);
        $processed = $gateway->handleWebhook($request->all());

        return response()->json([
            'status'    => $processed ? 'approved' : 'failed',
            'timestamp' => now()->toIso8601String(),
        ], $processed ? 200 : 400);
    }

    /**
     * Local sandbox endpoint to simulate gateway payment confirmation during testing/demo.
     */
    public function simulateSandbox(Request $request, string $transactionId): JsonResponse
    {
        $validated = $request->validate([
            'result' => ['nullable', 'in:completed,failed'],
        ]);

        $result = $validated['result'] ?? 'completed';

        return DB::transaction(function () use ($transactionId, $result) {
            $payment = Payment::where('transaction_id', $transactionId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payment->status === 'completed') {
                return $this->success([
                    'transaction_id' => $payment->transaction_id,
                    'payment_status' => $payment->status,
                    'order_number'   => $payment->order?->order_number,
                    'order_status'   => $payment->order?->status,
                ], 'Payment was already confirmed.');
            }

            $payment->update([
                'status'  => $result,
                'paid_at' => $result === 'completed' ? now() : null,
            ]);

            $order = $payment->order;

            if ($result === 'completed' && $order && $order->status === 'pending') {
                // Triggers OrderObserver::updated() -> sends "Payment Confirmed!" bell notification
                $order->update(['status' => 'paid']);
            }

            return $this->success([
                'transaction_id' => $payment->transaction_id,
                'payment_status' => $payment->status,
                'order_number'   => $order?->order_number,
                'order_status'   => $order?->fresh()->status,
            ], "Sandbox payment marked as {$result}.");
        });
    }

    private function resolveGateway(string $provider): PaymentGatewayInterface
    {
        return match ($provider) {
            'aba_payway' => new PayWayGateway(),
            'stripe'     => new StripeGateway(),
            'cod'        => new CodGateway(),
            default      => abort(404, 'Unsupported payment provider'),
        };
    }
}