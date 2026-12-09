<?php
namespace App\Http\Controllers;

use App\Http\Requests\Category\ListCategoriesRequest;
use App\Http\Requests\Category\MoveCategoryRequest;
use App\Http\Requests\Category\RenameCategoryRequest;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    public function __construct(private CategoryService $categories) {}

    public function index(ListCategoriesRequest $request): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->when(
                $request->filled('parent_id'),
                fn ($query) => $query->where('parent_id', $request->integer('parent_id')),
                fn ($query) => $query->whereNull('parent_id'),
            )
            ->with('translations')
            ->withCount('children')
            ->orderBy('id')
            ->paginate($request->perPage());

        return CategoryResource::collection($categories);
    }

    public function show(Category $category): CategoryResource
    {
        $category->load('translations')->loadCount(['children', 'titles']);

        return new CategoryResource($category);
    }

    public function store(StoreCategoryRequest $request): CategoryResource
    {
        $category = $this->categories->create($request->validated());

        return new CategoryResource($category->load('translations'));
    }

    public function update(RenameCategoryRequest $request, Category $category): CategoryResource
    {
        $category = $this->categories->rename($category, $request->validated('translations'));

        return new CategoryResource($category->load('translations'));
    }

    public function move(MoveCategoryRequest $request, Category $category): CategoryResource
    {
        $category = $this->categories->move($category, $request->validated('parent_id'));

        return new CategoryResource($category->load('translations'));
    }

    public function destroy(Category $category): Response
    {
        Gate::authorize('delete', $category);

        $this->categories->delete($category);

        return response()->noContent();
    }
}
