<?php
// app/Http/Requests/Title/ReorderGalleryRequest.php
namespace App\Http\Requests\Title;

use App\Models\Title;
use Illuminate\Foundation\Http\FormRequest;

class ReorderGalleryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('title'));
    }

    public function rules(): array
    {
        return [
            'order'   => ['required', 'array', 'min:1', 'max:'.Title::GALLERY_LIMIT],
            'order.*' => ['integer', 'distinct'],
        ];
    }
}
