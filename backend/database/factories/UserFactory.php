<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use App\Support\CpfHasher;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cpf = fake()->numerify('###########');

        return [
            'role_id' => Role::query()->first()?->id,
            'name' => fake()->name(),
            'address' => fake()->address(),
            'cpf_hash' => CpfHasher::hash($cpf),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('(##) #####-####'),
            'password' => static::$password ??= Hash::make('password'),
            'points' => 0,
            'remember_token' => Str::random(10),
        ];
    }
}
