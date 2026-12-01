<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Support\CpfHasher;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(private readonly UserRepository $users) {}

    public function register(array $data): array
    {
        $cpfHash = CpfHasher::hash($data['cpf']);

        if (User::query()->where('cpf_hash', $cpfHash)->exists()) {
            throw ValidationException::withMessages(['cpf' => 'Este CPF já está cadastrado.']);
        }

        $role = Role::query()->where('name', 'CADASTRADO')->firstOrFail();

        $user = $this->users->create([
            'role_id' => $role->id,
            'name' => $data['name'],
            'address' => $data['address'],
            'cpf_hash' => $cpfHash,
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'points' => 0,
        ]);

        $user->load('role');
        $token = $user->createToken('entrelares-api')->plainTextToken;

        return compact('user', 'token');
    }

    public function login(string $login, string $password): array
    {
        $login = trim($login);
        $user = str_contains($login, '@')
            ? $this->users->findByEmail(mb_strtolower($login))
            : $this->users->findByCpfHash(CpfHasher::hash($login));

        $passwordMatches = $user && Hash::check($password, $user->getRawOriginal('password'));

        if (! $user || ! $passwordMatches) {
            throw ValidationException::withMessages(['login' => 'Credenciais inválidas.']);
        }

        $token = $user->createToken('entrelares-api')->plainTextToken;

        return compact('user', 'token');
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }
}
