<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function view(User $actor, User $target): bool
    {
        return $actor->id === $target->id || $actor->role?->privilege_level >= 4;
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->id === $target->id || $actor->role?->privilege_level >= 4;
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->role?->privilege_level >= 4;
    }
}
