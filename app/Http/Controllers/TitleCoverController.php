<?php
namespace App\Http\Controllers;

use App\Http\Requests\Title\UploadTitleCoverRequest;
use App\Models\Title;
use App\Services\ImageStore;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TitleCoverController extends Controller
{
    public function __construct(private ImageStore $images) {}

    public function store(UploadTitleCoverRequest $request, Title $title)
    {
        $media = $this->images->store($title, 'cover', $request->file('cover'));

        return response()->json(['data' => ['cover_url' => $media->getUrl()]], 201);
    }

    public function destroy(Title $title): Response
    {
        Gate::authorize('update', $title);

        $this->images->clear($title, 'cover');

        return response()->noContent();
    }
}
