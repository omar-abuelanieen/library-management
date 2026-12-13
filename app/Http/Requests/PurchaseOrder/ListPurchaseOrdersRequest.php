<?php
namespace App\Http\Requests\PurchaseOrder;

use App\Enums\PurchaseOrderStatus;
use App\Http\Requests\Pagination\ListCategoriesRequest;
use App\Models\PurchaseOrder;
use Illuminate\Validation\Rule;

class ListPurchaseOrdersRequest extends ListCategoriesRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', PurchaseOrder::class);
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'status'      => ['sometimes', Rule::enum(PurchaseOrderStatus::class)],
            'supplier_id' => ['sometimes', 'integer'],
        ]);
    }
}
