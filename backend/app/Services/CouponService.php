<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\User;
use App\Models\UserCoupon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CouponService
{
    public function __construct(private readonly PointsService $points) {}

    public function exchange(User $user, Coupon $coupon): UserCoupon
    {
        $this->points->exchangeCoupon($user, $coupon);

        return $user->userCoupons()->latest('id')->firstOrFail();
    }

    public function usableCoupon(User $user, int $userCouponId): UserCoupon
    {
        $unit = UserCoupon::query()->with('coupon')
            ->whereKey($userCouponId)
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->lockForUpdate()
            ->first();

        if (! $unit) {
            throw ValidationException::withMessages(['coupon' => 'Cupom inválido, usado ou não pertence ao usuário.']);
        }

        if ($unit->coupon->valid_until && $unit->coupon->valid_until->isPast()) {
            throw ValidationException::withMessages(['coupon' => 'Cupom expirado.']);
        }

        return $unit;
    }
}
