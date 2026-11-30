<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'email' => $this->email,
            'phone' => $this->phone,
            'points' => $this->points,
            'role' => $this->whenLoaded('role', fn () => [
                'name' => $this->role->name,
                'privilege_level' => $this->role->privilege_level,
            ]),
        ];
    }
}
