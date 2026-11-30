<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Services\CouponService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function __construct(private readonly CouponService $coupons) {}

    public function index(Request $request): JsonResponse
    {
        $available = Coupon::query()->orderBy('points_cost')->get();
        $units = $request->user()->userCoupons()->with('coupon')->latest()->get();

        return response()->json([
            'points' => $request->user()->points,
            'available' => $available,
            'owned' => $units,
            'history' => $request->user()->pointTransactions()->latest()->get(),
        ]);
    }

    public function exchange(Request $request, Coupon $coupon): JsonResponse
    {
        $unit = $this->coupons->exchange($request->user(), $coupon);

        return response()->json([
            'message' => 'Cupom resgatado.',
            'coupon' => $unit->load('coupon'),
            'points' => $request->user()->fresh()->points,
        ], 201);
    }
}
