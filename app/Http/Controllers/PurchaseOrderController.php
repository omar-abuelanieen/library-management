<?php
namespace App\Http\Controllers;

use App\Http\Requests\PurchaseOrder\ListPurchaseOrdersRequest;
use App\Http\Requests\PurchaseOrder\StorePurchaseOrderRequest;
use App\Http\Requests\PurchaseOrder\UpdatePurchaseOrderRequest;
use App\Http\Resources\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PurchaseOrderController extends Controller
{
    private const WITH = ['supplier', 'lines.title.translations'];

    public function __construct(private PurchaseOrderService $orders) {}

    public function index(ListPurchaseOrdersRequest $request): AnonymousResourceCollection
    {
        $orders = PurchaseOrder::query()
            ->when($request->validated('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->validated('supplier_id'), fn ($q, $id) => $q->where('supplier_id', $id))
            ->with(self::WITH)
            ->orderByDesc('id')
            ->paginate($request->perPage());

        return PurchaseOrderResource::collection($orders);
    }

    public function show(PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        Gate::authorize('view', $purchaseOrder);

        return new PurchaseOrderResource($purchaseOrder->load(self::WITH));
    }

    public function store(StorePurchaseOrderRequest $request): JsonResponse
    {
        $order = $this->orders->create($request->validated(), $request->user());

        return (new PurchaseOrderResource($order->load(self::WITH)))->response()->setStatusCode(201);
    }

    public function update(UpdatePurchaseOrderRequest $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        $order = $this->orders->update($purchaseOrder, $request->validated());

        return new PurchaseOrderResource($order->load(self::WITH));
    }

    public function place(Request $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        Gate::authorize('place', $purchaseOrder);

        return new PurchaseOrderResource(
            $this->orders->place($purchaseOrder, $request->user())->load(self::WITH)
        );
    }

    public function cancel(Request $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        Gate::authorize('cancel', $purchaseOrder);

        return new PurchaseOrderResource(
            $this->orders->cancel($purchaseOrder, $request->user())->load(self::WITH)
        );
    }
    public function receive(Request $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
{
    Gate::authorize('receive', $purchaseOrder);

    return new PurchaseOrderResource(
        $this->orders->receive($purchaseOrder, $request->user())->load(self::WITH)
    );
}
}
