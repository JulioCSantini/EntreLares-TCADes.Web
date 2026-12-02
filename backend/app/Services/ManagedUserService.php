<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Support\CpfHasher;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;

class ManagedUserService
{
    public function __construct(private readonly UserRepository $users) {}

    public function create(array $data): User
    {
        return $this->users->create($this->attributes($data))->load('role');
    }

    public function update(User $user, array $data): User
    {
        if (! in_array($user->role?->name, ['VENDEDOR', 'VISTORIADOR'], true)) {
            throw new AuthorizationException('Apenas contas de vendedor ou vistoriador podem ser gerenciadas por este recurso.');
        }

        return $this->users->update($user, $this->attributes($data, true));
    }

    private function attributes(array $data): array
    {
        $attributes = [];

        foreach (['name', 'address', 'email', 'phone'] as $field) {
            if (array_key_exists($field, $data)) {
                $attributes[$field] = $data[$field];
            }
        }

        if (array_key_exists('role', $data)) {
            $attributes['role_id'] = Role::query()->where('name', $data['role'])->firstOrFail()->id;
        }

        if (array_key_exists('cpf', $data)) {
            $attributes['cpf_hash'] = CpfHasher::hash($data['cpf']);
        }

        if (array_key_exists('password', $data)) {
            $attributes['password'] = Hash::make($data['password']);
        }

        return $attributes;
    }
}