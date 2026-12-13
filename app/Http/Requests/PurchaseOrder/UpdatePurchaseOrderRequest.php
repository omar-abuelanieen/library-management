<?php
namespace App\Http\Requests\PurchaseOrder;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
{
    return $this->user()->can('update', $this->route('purchaseOrder'));
}

    public function rules(): array
    {
        return [
            'supplier_id'        => ['sometimes', 'integer', 'exists:suppliers,id,deleted_at,NULL'],
            'lines'              => ['sometimes', 'array', 'min:1', 'max:200'],
            'lines.*.title_id'   => ['required_with:lines', 'integer', 'distinct', 'exists:titles,id'],
            'lines.*.quantity'   => ['required_with:lines', 'integer', 'min:1', 'max:10000'],
        ];
    }
}
