<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Traits\ApiResponse;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $orders = Order::with(['items.variant.product', 'payment'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return $this->success($orders, 'Orders retrieved successfully');
    }

    public function show(Request $request, int $id)
    {
        $order = Order::with(['items.variant.product', 'payment'])
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        return $this->success($order, 'Order details retrieved');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'shipping_address' => 'required|string|max:255',
            'contact_phone'    => 'required|string|max:30',
            'notes'            => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        $cart = Cart::with('items')->where('user_id', $user->id)->first();

        if (! $cart || $cart->items->isEmpty()) {
            return $this->error('Your shopping cart is empty.', 400);
        }

        try {
            $order = DB::transaction(function () use ($user, $cart, $validated) {
                $totalAmount = 0;
                $orderItemsPayload = [];

                foreach ($cart->items as $cartItem) {
                    // Lock the variant row in MySQL to prevent race conditions
                    $variant = ProductVariant::with('product')
                        ->where('id', $cartItem->product_variant_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (! $variant->is_active || $variant->stock_quantity < $cartItem->quantity) {
                        throw new Exception(
                            "Insufficient stock for {$variant->product->name} ({$variant->sku}). Available: {$variant->stock_quantity}"
                        );
                    }

                    // Deduct stock atomically
                    $variant->decrement('stock_quantity', $cartItem->quantity);

                    $lineTotal = (float) $variant->price * $cartItem->quantity;
                    $totalAmount += $lineTotal;

                    $orderItemsPayload[] = [
                        'product_variant_id' => $variant->id,
                        'unit_price'         => $variant->price,
                        'quantity'           => $cartItem->quantity,
                    ];
                }

                $order = Order::create([
                    'user_id'          => $user->id,
                    'order_number'     => 'ORD-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -5)),
                    'total_amount'     => $totalAmount,
                    'status'           => 'pending',
                    'shipping_address' => $validated['shipping_address'],
                    'contact_phone'    => $validated['contact_phone'],
                    'notes'            => $validated['notes'] ?? null,
                ]);

                $order->items()->createMany($orderItemsPayload);

                // Clear the customer's cart after order creation
                $cart->items()->delete();

                return $order->load('items.variant.product');
            });

            return $this->success($order, 'Order placed successfully', 201);
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
