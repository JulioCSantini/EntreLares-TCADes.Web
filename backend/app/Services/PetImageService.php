<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class PetImageService
{
    public function resolve(?UploadedFile $upload, string $species): string
    {
        if ($upload) {
            return '/storage/'.$upload->store('pets', 'public');
        }

        try {
            $response = $species === 'GATO'
                ? Http::timeout(3)->get('https://api.thecatapi.com/v1/images/search')
                : Http::timeout(3)->get('https://dog.ceo/api/breeds/image/random');

            if ($response->successful()) {
                $url = $species === 'GATO'
                    ? data_get($response->json(), '0.url')
                    : data_get($response->json(), 'message');

                if (is_string($url) && $url !== '') {
                    return $url;
                }
            }
        } catch (\Throwable) {
        }

        return '/images/pet-placeholder.svg';
    }
}
