<?php

namespace App\Services;

use App\Models\Pet;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PetService
{
    public function __construct(
        private readonly PointsService $points,
        private readonly PetImageService $images,
    ) {}

    public function register(User $user, array $data): Pet
    {
        return DB::transaction(function () use ($user, $data) {
            $pet = Pet::query()->create([
                'registered_by' => $user->id,
                'name' => $data['name'],
                'breed' => $data['breed'],
                'species' => $data['species'],
                'location' => $data['location'],
                'photo_url' => $this->images->resolve($data['photo'] ?? null, $data['species']),
                'status' => 'DISPONIVEL',
            ]);

            $this->points->creditPetRegistration($user, $pet);
            return $pet;
        });
    }

    public function adopt(User $user, Pet $pet): Pet
    {
        if ($pet->registered_by === $user->id) {
            throw ValidationException::withMessages(['pet' => 'Você não pode adotar seu próprio pet.']);
        }

        return DB::transaction(function () use ($user, $pet) {
            $locked = Pet::query()->lockForUpdate()->findOrFail($pet->id);

            if ($locked->status->value !== 'DISPONIVEL') {
                throw ValidationException::withMessages(['pet' => 'Este pet não está disponível.']);
            }

            $locked->update(['status' => 'ADOTADO', 'adopted_by' => $user->id]);
            $this->points->creditAdoption($user, $locked);

            return $locked->fresh();
        });
    }
}
