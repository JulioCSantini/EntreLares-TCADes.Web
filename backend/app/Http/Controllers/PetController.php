<?php

namespace App\Http\Controllers;

use App\Http\Resources\PetResource;
use App\Models\Pet;
use App\Services\PetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PetController extends Controller
{
    public function __construct(private readonly PetService $pets) {}

    public function index(Request $request): JsonResponse
    {
        $query = Pet::query();

        if ($request->filled('species')) {
            $query->where('species', $request->string('species')->upper()->toString());
        }

        $pets = $query->latest()->paginate(12);
        return response()->json(PetResource::collection($pets)->resolve());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'breed' => ['required', 'string', 'max:255'],
            'species' => ['required', 'in:CAO,GATO'],
            'location' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $validated['photo'] = $request->file('photo');
        $pet = $this->pets->register($request->user(), $validated);

        return response()->json(['pet' => (new PetResource($pet))->resolve()], 201);
    }

    public function adopt(Request $request, Pet $pet): JsonResponse
    {
        Gate::authorize('adopt', $pet);
        $pet = $this->pets->adopt($request->user(), $pet);

        return response()->json([
            'message' => 'Pet adotado com sucesso.',
            'pet' => (new PetResource($pet))->resolve(),
            'points' => $request->user()->fresh()->points,
        ]);
    }

    public function update(Request $request, Pet $pet): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'breed' => ['sometimes', 'string', 'max:255'],
            'species' => ['sometimes', 'in:CAO,GATO'],
            'location' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', 'in:DISPONIVEL,ADOTADO'],
        ]);

        $pet->update($validated);
        return response()->json(['pet' => (new PetResource($pet->fresh()))->resolve()]);
    }

    public function destroy(Request $request, Pet $pet): JsonResponse
    {
        Gate::authorize('delete', $pet);
        $pet->delete();
        return response()->json(['message' => 'Pet excluído.']);
    }
}
