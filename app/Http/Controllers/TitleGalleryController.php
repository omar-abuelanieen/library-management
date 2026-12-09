<?php
namespace App\Http\Controllers;
use App\Http\Requests\Title\ReorderGalleryRequest;
use App\Http\Requests\Title\UploadGalleryRequest;
use App\Models\Title;
use App\Services\TitleGalleryService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
class TitleGalleryController extends Controller
{
    public function __construct(private TitleGalleryService $gallery) {}

    public function store(UploadGalleryRequest $request, Title $title)
    {
        $added = $this->gallery->add($title, $request->file('images'));

        return response()->json([
            'data' => collect($added)->map(fn ($m) => ['id' => $m->id, 'url' => $m->getUrl()]),
        ], 201);
    }

    public function reorder(ReorderGalleryRequest $request, Title $title): Response
    {
        $this->gallery->reorder($title, $request->validated('order'));

        return response()->noContent();
    }

    public function destroy(Title $title, int $media): Response
    {
        Gate::authorize('update', $title);

        $this->gallery->remove($title, $media);

        return response()->noContent();
    }
}
