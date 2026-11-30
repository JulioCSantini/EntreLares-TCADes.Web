<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private readonly CheckoutService $checkout) {}

    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate(['user_coupon_id' => ['nullable', 'integer', 'exists:user_coupons,id']]);
        $order = $this->checkout->checkout($request->user(), $validated['user_coupon_id'] ?? null);

        return response()->json(['order' => $order], 201);
    }

    public function mine(Request $request): JsonResponse
    {
        $orders = Order::query()->with('items.product')->where('user_id', $request->user()->id)->latest()->get();
        return response()->json(['orders' => $orders]);
    }

    public function seller(Request $request): JsonResponse
    {
        $items = OrderItem::query()->with(['order.user', 'product'])
            ->where('seller_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json(['items' => $items]);
    }

    public function decide(Request $request, OrderItem $item): JsonResponse
    {
        if ($item->seller_id !== $request->user()->id) {
            abort(403, 'Sem permissão para responder este pedido.');
        }

        $validated = $request->validate(['status' => ['required', 'in:ACEITO,RECUSADO']]);
        $item->update(['status' => $validated['status']]);

        return response()->json(['item' => $item->fresh(['order', 'product'])]);
    }
}
