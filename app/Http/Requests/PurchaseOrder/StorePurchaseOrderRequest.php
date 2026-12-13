<?php
namespace App\Http\Requests\PurchaseOrder;

use App\Models\PurchaseOrder;
use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', PurchaseOrder::class);
    }

    public function rules(): array
    {
        return [
            'supplier_id'        => ['required', 'integer', 'exists:suppliers,id,deleted_at,NULL'],
            'lines'              => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.title_id'   => ['required', 'integer', 'distinct', 'exists:titles,id'],
            'lines.*.quantity'   => ['required', 'integer', 'min:1', 'max:10000'],
        ];
    }
}
