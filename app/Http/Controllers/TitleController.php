<?php
// app/Http/Controllers/TitleController.php
namespace App\Http\Controllers;

use App\Http\Requests\Pagination\ListCategoriesRequest;
use App\Http\Requests\Title\StoreTitleRequest;
use App\Http\Requests\Title\UpdateTitleRequest;
use App\Http\Resources\TitleResource;
use App\Models\Title;
use App\Services\TitleService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Services\TitleSearchService;
use App\Http\Requests\Title\SearchTitlesRequest;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TitleController extends Controller
{
private const WITH = ['translations', 'authors', 'category.translations', 'category.media', 'media'];

    public function __construct(private TitleService $titles) {}

  public function index(SearchTitlesRequest $request, TitleSearchService $search): AnonymousResourceCollection
{
    return TitleResource::collection(
        $search->search($request->validated(), $request->perPage())
    );
}

    public function show(Title $title): TitleResource
    {
        return new TitleResource($title->load(self::WITH));
    }

    public function store(StoreTitleRequest $request): TitleResource
    {
        $title = $this->titles->create($request->validated());

        return new TitleResource($title->load(self::WITH));
    }

    public function update(UpdateTitleRequest $request, Title $title): TitleResource
    {
        $title = $this->titles->update($title, $request->validated());

        return new TitleResource($title->load(self::WITH));
    }

    public function destroy(Title $title): Response
    {
        Gate::authorize('delete', $title);

        $this->titles->delete($title);

        return response()->noContent();
    }
}
