<?php
namespace App\Http\Requests\Title;

use App\Enums\Locale;
use App\Models\Title;
use App\Rules\ValidIsbn;
use App\Support\Isbn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTitleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Title::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->isbn) && ($normalized = Isbn::normalize($this->isbn))) {
            $this->merge(['isbn' => $normalized]);
        }
    }

    public function rules(): array
    {
        $default = config('translatable.fallback_locale');

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'isbn' => ['required', 'string', new ValidIsbn, Rule::unique('titles', 'isbn')],
            'author_id' => ['required', 'integer', 'exists:authors,id'],
            'assistant_id' => ['nullable', 'integer', 'exists:authors,id', 'different:author_id'],
            'translations' => ['required', 'array:'.implode(',', Locale::codes())],
            'translations.'.$default.'.name' => ['required', 'string', 'max:255'],
            'translations.*.name' => ['required', 'string', 'max:255'],
            'translations.*.subtitle' => ['nullable', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
