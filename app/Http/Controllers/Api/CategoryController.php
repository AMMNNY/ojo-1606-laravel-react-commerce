<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Support\CatalogImages;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $records = Category::query()->orderByDesc('id')->paginate($this->perPage($request))->withQueryString();

        return CategoryResource::collection($records);
    }

    public function store(CategoryRequest $request, CatalogImages $images): CategoryResource
    {
        $category = $images->save(new Category, $request->validated());

        return new CategoryResource($category);
    }

    public function show(Category $category): CategoryResource
    {
        return new CategoryResource($category);
    }

    public function update(CategoryRequest $request, Category $category, CatalogImages $images): CategoryResource
    {
        $category = $images->save($category, $request->validated());

        return new CategoryResource($category);
    }

    public function destroy(Category $category, CatalogImages $images): Response
    {
        abort_if($category->products()->exists(), 409, 'Delete or move this category’s products first.');
        $images->delete($category);

        return response()->noContent();
    }
}
