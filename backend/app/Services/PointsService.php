<?php

namespace App\Services;

use App\Enums\PointTransactionType;
use App\Models\Coupon;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PointsService
{
    public function creditPetRegistration(User $user, Pet $pet): void
    {
        DB::transaction(function () use ($user, $pet) {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            $amount = (int) config('points.register_pet', 50);

            $locked->increment('points', $amount);
            $locked->pointTransactions()->create([
                'type' => PointTransactionType::Resgate,
                'points' => $amount,
                'pet_id' => $pet->id,
            ]);
        });
    }

    public function creditAdoption(User $adopter, Pet $pet): void
    {
        DB::transaction(function () use ($adopter, $pet) {
            $locked = User::query()->lockForUpdate()->findOrFail($adopter->id);
            $amount = (int) config('points.adopt_pet', 100);

            $locked->increment('points', $amount);
            $locked->pointTransactions()->create([
                'type' => PointTransactionType::Adocao,
                'points' => $amount,
                'pet_id' => $pet->id,
            ]);
        });
    }

    public function exchangeCoupon(User $user, Coupon $coupon): void
    {
        DB::transaction(function () use ($user, $coupon) {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($locked->points < $coupon->points_cost) {
                throw ValidationException::withMessages(['points' => 'Saldo de pontos insuficiente.']);
            }

            $locked->decrement('points', $coupon->points_cost);
            $locked->pointTransactions()->create([
                'type' => PointTransactionType::TrocaCupom,
                'points' => -$coupon->points_cost,
                'coupon_id' => $coupon->id,
            ]);
            $locked->userCoupons()->create(['coupon_id' => $coupon->id]);
        });
    }
}
