<?php
namespace App\Http\Requests\Copy;

class MarkForSaleRequest extends ReasonRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'price_minor' => ['required', 'integer', 'min:1', 'max:100000000'],
        ]);
    }
}
