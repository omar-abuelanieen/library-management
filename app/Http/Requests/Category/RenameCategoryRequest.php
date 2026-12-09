<?php
namespace App\Http\Requests\Category;

use App\Enums\Locale;
use Illuminate\Foundation\Http\FormRequest;

class RenameCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('category'));
    }

    public function rules(): array
    {
        return [
            'translations' => ['required', 'array', 'min:1', 'array:'.implode(',', Locale::codes())],
            'translations.*.name' => ['required', 'string', 'max:255'],
        ];
    }
}
