<?php
// app/Http/Controllers/CopyPhotoController.php
namespace App\Http\Controllers;

use App\Http\Requests\Copy\StoreCopyPhotoRequest;
use App\Http\Requests\Pagination\ListCategoriesRequest;
use App\Http\Resources\CopyPhotoResource;
use App\Models\Copy;
use App\Models\User;
use App\Services\CopyPhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CopyPhotoController extends Controller
{
    public function __construct(private CopyPhotoService $photos) {}

    public function index(ListCategoriesRequest $request, Copy $copy): AnonymousResourceCollection
    {
        Gate::allowIf(fn (User $user) => $user->can('inventory.view'));

        return CopyPhotoResource::collection(
            $this->photos->query($copy)->paginate($request->perPage())
        );
    }

    public function store(StoreCopyPhotoRequest $request, Copy $copy): JsonResponse
    {
        $media = $this->photos->add($copy, $request->file('photo'));

        return (new CopyPhotoResource($media))->response()->setStatusCode(201);
    }

    public function destroy(Copy $copy, int $photo): Response
    {
        Gate::allowIf(fn (User $user) => $user->can('inventory.adjust'));

        $this->photos->delete($copy, $photo);

        return response()->noContent();
    }
}
