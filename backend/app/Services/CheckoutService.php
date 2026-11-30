<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private readonly CouponService $coupons) {}

    public function checkout(User $user, ?int $userCouponId = null): Order
    {
        return DB::transaction(function () use ($user, $userCouponId) {
            $cart = Cart::query()->with('items.product')->where('user_id', $user->id)->lockForUpdate()->first();

            if (! $cart || $cart->items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Carrinho vazio.']);
            }

            $subtotal = 0;
            foreach ($cart->items as $item) {
                $product = $item->product;
                if ($product->stock < $item->quantity) {
                    throw ValidationException::withMessages(['quantity' => 'Estoque insuficiente para '.$product->name.'.']);
                }
                $subtotal += (float) $product->price * $item->quantity;
            }

            $discount = 0;
            $unit = null;

            if ($userCouponId) {
                $unit = $this->coupons->usableCoupon($user, $userCouponId);
                $discount = round($subtotal * $unit->coupon->discount_percent / 100, 2);
            }

            $total = round($subtotal - $discount, 2);

            $order = Order::query()->create([
                'user_id' => $user->id,
                'user_coupon_id' => $unit?->id,
                'total' => $total,
                'discount' => $discount,
                'status' => 'PENDENTE',
            ]);

            foreach ($cart->items as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'seller_id' => $item->product->seller_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->product->price,
                    'status' => 'PENDENTE',
                ]);

                $item->product->decrement('stock', $item->quantity);
            }

            if ($unit) {
                $unit->update(['used_at' => now()]);
            }

            $cart->items()->delete();

            return $order->load('items.product');
        });
    }
}
