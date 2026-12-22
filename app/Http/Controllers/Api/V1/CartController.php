<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $cart = Cart::firstOrCreate(['user_id' => $request->user()->id]);
        $cart->load('items.variant.product');

        return $this->formatCartResponse($cart);
    }

    public function addItem(Request $request)
    {
        $validated = $request->validate([
            'product_variant_id' => 'required|exists:product_variants,id',
            'quantity'           => 'required|integer|min:1',
        ]);

        $variant = ProductVariant::findOrFail($validated['product_variant_id']);

        if (! $variant->is_active || $variant->stock_quantity < $validated['quantity']) {
            return $this->error("Only {$variant->stock_quantity} units available in stock.", 422);
        }

        $cart = Cart::firstOrCreate(['user_id' => $request->user()->id]);

        $cartItem = $cart->items()->where('product_variant_id', $variant->id)->first();

        if ($cartItem) {
            $newQty = $cartItem->quantity + $validated['quantity'];
            if ($variant->stock_quantity < $newQty) {
                return $this->error("Cannot add more. Only {$variant->stock_quantity} units in stock.", 422);
            }
            $cartItem->update(['quantity' => $newQty]);
        } else {
            $cart->items()->create([
                'product_variant_id' => $variant->id,
                'quantity'           => $validated['quantity'],
            ]);
        }

        $cart->load('items.variant.product');

        return $this->formatCartResponse($cart, 'Item added to cart');
    }

    public function updateItem(Request $request, int $itemId)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $cart = Cart::firstOrCreate(['user_id' => $request->user()->id]);
        $cartItem = $cart->items()->with('variant')->where('id', $itemId)->firstOrFail();

        if ($cartItem->variant->stock_quantity < $validated['quantity']) {
            return $this->error("Only {$cartItem->variant->stock_quantity} units available in stock.", 422);
        }

        $cartItem->update(['quantity' => $validated['quantity']]);
        $cart->load('items.variant.product');

        return $this->formatCartResponse($cart, 'Cart quantity updated');
    }

    public function removeItem(Request $request, int $itemId)
    {
        $cart = Cart::firstOrCreate(['user_id' => $request->user()->id]);
        $cart->items()->where('id', $itemId)->delete();

        $cart->load('items.variant.product');

        return $this->formatCartResponse($cart, 'Item removed from cart');
    }

    private function formatCartResponse(Cart $cart, string $message = 'Cart retrieved')
    {
        $items = $cart->items->map(function (CartItem $item) {
            $subtotal = (float) $item->variant->price * $item->quantity;
            return [
                'id'                 => $item->id,
                'product_variant_id' => $item->product_variant_id,
                'product_name'       => $item->variant->product->name,
                'sku'                => $item->variant->sku,
                'attributes'         => $item->variant->attributes,
                'unit_price'         => (float) $item->variant->price,
                'quantity'           => $item->quantity,
                'stock_available'    => $item->variant->stock_quantity,
                'subtotal'           => $subtotal,
            ];
        });

        return $this->success([
            'cart_id'      => $cart->id,
            'items'        => $items,
            'total_items'  => $items->sum('quantity'),
            'total_amount' => round($items->sum('subtotal'), 2),
        ], $message);
    }
}
