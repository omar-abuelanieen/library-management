<?php
// app/Http/Requests/Supplier/ListSuppliersRequest.php
namespace App\Http\Requests\Supplier;

use App\Http\Requests\Pagination\ListCategoriesRequest;
use App\Models\Supplier;

class ListSuppliersRequest extends ListCategoriesRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Supplier::class);
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'search' => ['sometimes', 'string', 'max:255'],
        ]);
    }
}
