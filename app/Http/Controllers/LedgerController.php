<?php
// app/Http/Controllers/LedgerController.php
namespace App\Http\Controllers;

use App\Http\Requests\Pagination\ListCategoriesRequest;
use App\Http\Resources\LedgerEntryResource;
use App\Models\Copy;
use App\Models\LedgerEntry;
use App\Models\Title;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class LedgerController extends Controller
{
    public function copy(ListCategoriesRequest $request, Copy $copy): AnonymousResourceCollection
    {
        Gate::authorize('viewLedger', $copy);

        return $this->page(LedgerEntry::where('copy_id', $copy->id), $request);
    }

    public function title(ListCategoriesRequest $request, int $title): AnonymousResourceCollection
    {
        Gate::authorize('viewLedger', Copy::class);

        $title = Title::withTrashed()->findOrFail($title);

        return $this->page(LedgerEntry::where('title_id', $title->id), $request);
    }

    private function page(Builder $query, ListCategoriesRequest $request): AnonymousResourceCollection
    {
        return LedgerEntryResource::collection(
            $query->with(['user', 'reversedBy'])
                ->orderByDesc('id')
                ->paginate($request->perPage())
        );
    }
}
