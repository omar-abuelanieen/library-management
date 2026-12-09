<?php
namespace App\Http\Controllers;

use App\Http\Requests\Author\AuthorRequest;
use App\Http\Requests\Pagination\ListCategoriesRequest as PaginatedRequest;
use App\Http\Resources\AuthorResource;
use App\Models\Author;
use App\Services\AuthorService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AuthorController extends Controller
{
    public function __construct(private AuthorService $authors) {}

    public function index(PaginatedRequest $request): AnonymousResourceCollection
    {
        return AuthorResource::collection(
            Author::query()->orderBy('id')->paginate($request->perPage())
        );
    }

    public function store(AuthorRequest $request): AuthorResource
    {
        return new AuthorResource($this->authors->create($request->validated()));
    }

    public function update(AuthorRequest $request, Author $author): AuthorResource
    {
        return new AuthorResource($this->authors->update($author, $request->validated()));
    }

    public function destroy(Author $author): Response
    {
        Gate::authorize('delete', $author);

        $this->authors->delete($author);

        return response()->noContent();
    }
}
