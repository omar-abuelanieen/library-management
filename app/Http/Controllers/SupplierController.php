<?php
namespace App\Http\Controllers;

use App\Http\Requests\Supplier\ListSuppliersRequest;
use App\Http\Requests\Supplier\StoreSupplierRequest;
use App\Http\Requests\Supplier\UpdateSupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use App\Services\SupplierService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SupplierController extends Controller
{
    public function __construct(private SupplierService $suppliers) {}

    public function index(ListSuppliersRequest $request): AnonymousResourceCollection
    {
        $suppliers = Supplier::query()
            ->when($request->validated('search'), fn ($query, $search) =>
                $query->where('name', 'like', addcslashes($search, '%_\\').'%'))
            ->withCount('purchaseOrders')
            ->orderBy('name')
            ->paginate($request->perPage());

        return SupplierResource::collection($suppliers);
    }

    public function show(Supplier $supplier): SupplierResource
    {
        Gate::authorize('view', $supplier);

        return new SupplierResource($supplier->loadCount('purchaseOrders'));
    }

    public function store(StoreSupplierRequest $request): JsonResponse
    {
        $supplier = $this->suppliers->create($request->validated());

        return (new SupplierResource($supplier))->response()->setStatusCode(201);
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): SupplierResource
    {
        return new SupplierResource($this->suppliers->update($supplier, $request->validated()));
    }

    public function destroy(Supplier $supplier): Response
    {
        Gate::authorize('delete', $supplier);

        $this->suppliers->delete($supplier);

        return response()->noContent();
    }
}
