<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function __construct(private readonly SearchService $search) {}

    public function index(Request $request): JsonResponse
    {
        $products = $this->search->search(
            $request->string('search')->toString(),
            $request->filled('category') ? $request->string('category')->toString() : null,
        );

        return response()->json(ProductResource::collection($products)->resolve());
    }

    public function categories(): JsonResponse
    {
        return response()->json([
            'categories' => ProductCategory::query()->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    public function sellerProducts(Request $request): JsonResponse
    {
        $products = Product::query()
            ->with('category')
            ->where('seller_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json(['products' => ProductResource::collection($products)->resolve()]);
    }

    public function adminIndex(): JsonResponse
    {
        $products = Product::query()->with(['category', 'seller'])->latest()->get();

        return response()->json(['products' => ProductResource::collection($products)->resolve()]);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json(['product' => (new ProductResource($product->load('category')))->resolve()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:product_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'stock' => ['required', 'integer', 'min:0'],
            'image_url' => ['required', 'url'],
        ]);

        $product = Product::query()->create(['seller_id' => $request->user()->id] + $validated);
        return response()->json(['product' => (new ProductResource($product->load('category')))->resolve()], 201);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        Gate::authorize('update', $product);

        $validated = $request->validate([
            'category_id' => ['sometimes', 'exists:product_categories,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string'],
            'price' => ['sometimes', 'numeric', 'min:0.01'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'image_url' => ['sometimes', 'url'],
        ]);

        $product->update($validated);
        return response()->json(['product' => (new ProductResource($product->fresh('category')))->resolve()]);
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        Gate::authorize('delete', $product);
        $product->delete();
        return response()->json(['message' => 'Produto excluído.']);
    }
}
