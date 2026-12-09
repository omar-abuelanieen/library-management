<?php
// app/Http/Requests/Title/UploadGalleryRequest.php
namespace App\Http\Requests\Title;

use App\Models\Title;
use App\Rules\ImageFile;
use Illuminate\Foundation\Http\FormRequest;

class UploadGalleryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('title'));
    }

    public function rules(): array
    {
        return [
            'images'   => ['required', 'array', 'min:1', 'max:'.Title::GALLERY_LIMIT],
            'images.*' => ImageFile::rules(),
        ];
    }
}
