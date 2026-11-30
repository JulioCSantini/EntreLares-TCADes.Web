<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function cart(User $user): Cart
    {
        return $user->cart()->firstOrCreate([])->load('items.product');
    }

    public function add(User $user, Product $product, int $quantity): Cart
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Quantidade deve ser positiva.']);
        }

        if ($product->stock < $quantity) {
            throw ValidationException::withMessages(['quantity' => 'Estoque insuficiente.']);
        }

        $cart = $this->cart($user);
        $item = $cart->items()->where('product_id', $product->id)->first();

        if ($item) {
            $newQuantity = $item->quantity + $quantity;
            if ($product->stock < $newQuantity) {
                throw ValidationException::withMessages(['quantity' => 'Estoque insuficiente.']);
            }
            $item->update(['quantity' => $newQuantity]);
        } else {
            $cart->items()->create(['product_id' => $product->id, 'quantity' => $quantity]);
        }

        return $this->cart($user);
    }

    public function updateQuantity(User $user, int $itemId, int $quantity): Cart
    {
        $cart = $this->cart($user);
        $item = $cart->items()->whereKey($itemId)->with('product')->firstOrFail();

        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Quantidade deve ser positiva.']);
        }

        if ($item->product->stock < $quantity) {
            throw ValidationException::withMessages(['quantity' => 'Estoque insuficiente.']);
        }

        $item->update(['quantity' => $quantity]);
        return $this->cart($user);
    }

    public function remove(User $user, int $itemId): Cart
    {
        $cart = $this->cart($user);
        $cart->items()->whereKey($itemId)->delete();
        return $this->cart($user);
    }
}
