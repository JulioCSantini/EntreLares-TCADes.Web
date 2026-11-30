<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json(['cart' => $this->serialize($this->cart->cart($request->user()))]);
    }

    public function add(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate(['quantity' => ['required', 'integer', 'min:1']]);
        $cart = $this->cart->add($request->user(), $product, $validated['quantity']);
        return response()->json(['cart' => $this->serialize($cart)], 201);
    }

    public function update(Request $request, int $item): JsonResponse
    {
        $validated = $request->validate(['quantity' => ['required', 'integer', 'min:1']]);
        $cart = $this->cart->updateQuantity($request->user(), $item, $validated['quantity']);
        return response()->json(['cart' => $this->serialize($cart)]);
    }

    public function destroy(Request $request, int $item): JsonResponse
    {
        $cart = $this->cart->remove($request->user(), $item);
        return response()->json(['cart' => $this->serialize($cart)]);
    }

    private function serialize($cart): array
    {
        $items = $cart->items->map(fn ($item) => [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'name' => $item->product->name,
            'image_url' => $item->product->image_url,
            'unit_price' => (float) $item->product->price,
            'quantity' => $item->quantity,
        ]);

        return ['id' => $cart->id, 'items' => $items, 'subtotal' => $items->sum(fn ($item) => $item['unit_price'] * $item['quantity'])];
    }
}
