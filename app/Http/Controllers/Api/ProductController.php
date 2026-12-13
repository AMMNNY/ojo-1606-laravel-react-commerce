<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Support\CatalogImages;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $records = Product::with('category')->orderByDesc('id')->paginate($this->perPage($request))->withQueryString();

        return ProductResource::collection($records);
    }

    public function store(ProductRequest $request, CatalogImages $images): ProductResource
    {
        $product = $images->save(new Product, $this->attributes($request->validated()));

        return new ProductResource($product->load('category'));
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load('category'));
    }

    public function update(ProductRequest $request, Product $product, CatalogImages $images): ProductResource
    {
        $product = $images->save($product, $this->attributes($request->validated()));

        return new ProductResource($product->load('category'));
    }

    public function destroy(Product $product, CatalogImages $images): Response
    {
        abort_if($product->items()->exists(), 409, 'Delete or reassign this product’s order items first.');
        $images->delete($product);

        return response()->noContent();
    }

    private function attributes(array $attributes): array
    {
        if (array_key_exists('price', $attributes)) {
            $attributes['price_cents'] = Money::toCents($attributes['price']);
            unset($attributes['price']);
        }

        return $attributes;
    }
}
