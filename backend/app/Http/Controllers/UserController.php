<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function __construct(private readonly UserRepository $users) {}

    public function index(): JsonResponse
    {
        $users = User::query()->with('role')->latest()->get();

        return response()->json(['users' => UserResource::collection($users)->resolve()]);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        Gate::authorize('view', $user);
        return response()->json(['user' => (new UserResource($user->load('role')))->resolve()]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'address' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'max:30'],
        ]);

        $updated = $this->users->update($user, $validated);
        return response()->json(['user' => (new UserResource($updated))->resolve()]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        Gate::authorize('delete', $user);
        $this->users->delete($user);
        return response()->json(['message' => 'Conta excluída.']);
    }
}
