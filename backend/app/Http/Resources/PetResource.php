<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'breed' => $this->breed,
            'species' => $this->species->value,
            'location' => $this->location,
            'photo_url' => $this->photo_url,
            'status' => $this->status->value,
            'registered_by' => $this->registered_by,
            'adopted_by' => $this->adopted_by,
        ];
    }
}
