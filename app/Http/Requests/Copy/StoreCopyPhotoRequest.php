<?php
// app/Http/Requests/Copy/StoreCopyPhotoRequest.php
namespace App\Http\Requests\Copy;

use Illuminate\Foundation\Http\FormRequest;

class StoreCopyPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('inventory.adjust');
    }

    public function rules(): array
    {
        return [
            'photo' => [
                'required', 'file',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',                  
                'dimensions:min_width=200,min_height=200,max_width=6000,max_height=6000',
            ],
        ];
    }
}
