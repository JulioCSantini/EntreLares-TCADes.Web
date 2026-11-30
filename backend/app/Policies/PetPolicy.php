<?php

namespace App\Policies;

use App\Models\Pet;
use App\Models\User;

class PetPolicy
{
    public function adopt(User $user, Pet $pet): bool
    {
        return $pet->registered_by !== $user->id && $pet->status->value === 'DISPONIVEL';
    }

    public function delete(User $user, Pet $pet): bool
    {
        return $user->role?->privilege_level >= 4;
    }
}
