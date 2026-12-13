<?php
// app/Http/Requests/Supplier/UpdateSupplierRequest.php
namespace App\Http\Requests\Supplier;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('supplier'));
    }

    public function rules(): array
    {
        return [
            'name'    => ['sometimes', 'required', 'string', 'max:255',
                          Rule::unique('suppliers', 'name')
                              ->ignore($this->route('supplier'))
                              ->whereNull('deleted_at')],
            'email'   => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone'   => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
