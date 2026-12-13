<?php
// app/Http/Controllers/CopyStatusController.php
namespace App\Http\Controllers;

use App\Http\Requests\Copy\MarkForSaleRequest;
use App\Http\Requests\Copy\ReasonRequest;
use App\Http\Resources\CopyResource;
use App\Http\Resources\LedgerEntryResource;
use App\Models\Copy;
use App\Models\LedgerEntry;
use App\Services\InventoryService;
use Illuminate\Support\Facades\Gate;

class CopyStatusController extends Controller
{
    public function __construct(private InventoryService $inventory) {}

    public function lost(ReasonRequest $request, Copy $copy): CopyResource
    {
        Gate::authorize('changeStatus', $copy);

        return new CopyResource(
            $this->inventory->markLost($copy, $request->user(), $request->validated('reason'))
        );
    }

    public function withdraw(ReasonRequest $request, Copy $copy): CopyResource
    {
        Gate::authorize('changeStatus', $copy);

        return new CopyResource(
            $this->inventory->markWithdrawn($copy, $request->user(), $request->validated('reason'))
        );
    }

    public function forSale(MarkForSaleRequest $request, Copy $copy): CopyResource
    {
        Gate::authorize('changeStatus', $copy);

        return new CopyResource($this->inventory->markForSale(
            $copy,
            $request->user(),
            $request->validated('reason'),
            $request->validated('price_minor'),
        ));
    }

    public function reverse(ReasonRequest $request, LedgerEntry $ledgerEntry): LedgerEntryResource
    {
        Gate::authorize('changeStatus', $ledgerEntry->copy);

        return new LedgerEntryResource(
            $this->inventory->reverse($ledgerEntry, $request->user(), $request->validated('reason'))
        );
    }
}
