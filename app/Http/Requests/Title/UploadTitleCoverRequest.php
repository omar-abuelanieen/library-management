<?php
namespace App\Http\Requests\Title;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class UploadTitleCoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('title'));
    }

    public function rules(): array
    {
        return [
            'cover' => [
                'required',
                File::image()
                    ->types(['jpg', 'jpeg', 'png', 'webp'])
                    ->max(5 * 1024)                        
                    ->dimensions(
                        Rule::dimensions()->minWidth(200)->minHeight(200)
                            ->maxWidth(4000)->maxHeight(4000)
                    ),
            ],
        ];
    }
}
