<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Str;

class SearchService
{
    public function search(string $term = '', ?string $category = null)
    {
        $query = Product::query()->with('category');

        if ($category) {
            $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('slug', $category));
        }

        $products = $query->get();

        if ($term === '') {
            return $products;
        }

        $needle = $this->normalize($term);

        return $products
            ->filter(function (Product $product) use ($needle) {
                $haystack = $this->normalize($product->name.' '.$product->description);
                similar_text($needle, $haystack, $percent);

                return str_contains($haystack, $needle)
                    || levenshtein(substr($needle, 0, 255), substr($haystack, 0, 255)) <= max(2, (int) floor(strlen($needle) * 0.35))
                    || $percent >= 55;
            })
            ->sortByDesc(fn (Product $product) => similar_text($needle, $this->normalize($product->name)));
    }

    private function normalize(string $value): string
    {
        $value = Str::ascii(Str::lower(trim($value)));
        return preg_replace('/[^a-z0-9 ]/', '', $value) ?? '';
    }
}
