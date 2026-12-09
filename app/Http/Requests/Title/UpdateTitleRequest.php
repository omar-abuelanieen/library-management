<?php
// app/Http/Requests/Title/UpdateTitleRequest.php
namespace App\Http\Requests\Title;

use App\Rules\ValidIsbn;
use App\Support\Isbn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTitleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('title'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->isbn) && ($normalized = Isbn::normalize($this->isbn))) {
            $this->merge(['isbn' => $normalized]);
        }
    }

    public function rules(): array
    {
        return [
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'isbn' => ['sometimes', 'required', 'string', new ValidIsbn,
                Rule::unique('titles', 'isbn')->ignore($this->route('title'))],
            'author_id' => ['sometimes', 'required', 'integer', 'exists:authors,id'],
            'assistant_id' => ['sometimes', 'nullable', 'integer', 'exists:authors,id', 'different:author_id'],
        ];
    }
}
