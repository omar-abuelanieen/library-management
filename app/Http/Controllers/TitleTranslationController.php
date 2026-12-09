<?php
// app/Http/Controllers/TitleTranslationController.php
namespace App\Http\Controllers;

use App\Http\Requests\Pagination\ListCategoriesRequest;
use App\Http\Requests\Title\TitleTranslationRequest;
use App\Http\Resources\TitleTranslationResource;
use App\Models\Title;
use App\Services\TitleTranslationService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TitleTranslationController extends Controller
{
    public function __construct(private TitleTranslationService $translations) {}

    public function index(ListCategoriesRequest $request, Title $title): AnonymousResourceCollection
    {
        Gate::authorize('manageTranslations', $title);

        return TitleTranslationResource::collection(
            $title->translations()->orderBy('id')->paginate($request->perPage())
        );
    }

    public function update(TitleTranslationRequest $request, Title $title, string $locale): TitleTranslationResource
    {
        return new TitleTranslationResource(
            $this->translations->put($title, $locale, $request->validated())
        );
    }

    public function destroy(Title $title, string $locale): Response
    {
        Gate::authorize('manageTranslations', $title);

        $this->translations->delete($title, $locale);

        return response()->noContent();
    }
}
