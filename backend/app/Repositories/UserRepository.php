<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class UserRepository
{
    public function findByEmail(string $email): ?User
    {
        return User::query()->with('role')->where('email', $email)->first();
    }

    public function findByCpfHash(string $cpfHash): ?User
    {
        return User::query()->with('role')->where('cpf_hash', $cpfHash)->first();
    }

    public function create(array $data): User
    {
        return User::query()->create($data);
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);
        return $user->fresh('role');
    }

    public function delete(User $user): void
    {
        $user->delete();
    }
}
