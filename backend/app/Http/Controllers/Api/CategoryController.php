<?php

namespace App\Http\Controllers\Api;

use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\FinancialWrite;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(TransactionType::class)],
        ]);

        $categories = $request->user()->categories()
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->orderBy('name')->orderBy('id')->get();

        return CategoryResource::collection($categories);
    }

    public function store(CategoryRequest $request): CategoryResource
    {
        $category = FinancialWrite::run(fn () => $request->user()->categories()->create($request->validated()));

        return new CategoryResource($category);
    }

    public function show(Category $category): CategoryResource
    {
        return new CategoryResource($category);
    }

    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $category->fill($request->validated());

        if ($category->isDirty('type') && $category->transactions()->exists()) {
            throw ValidationException::withMessages([
                'type' => 'Não é possível mudar o tipo de uma categoria com transações.',
            ]);
        }

        FinancialWrite::run(fn () => $category->save(), $category->isDirty('type') ? 'type' : null);

        return new CategoryResource($category);
    }

    public function destroy(Category $category): Response
    {
        if ($category->transactions()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Não é possível excluir uma categoria com transações.',
            ]);
        }

        FinancialWrite::run(fn () => $category->delete(), 'category');

        return response()->noContent();
    }
}
