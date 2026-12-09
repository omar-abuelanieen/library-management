<?php
namespace App\Http\Requests\Category;

use Illuminate\Foundation\Http\FormRequest;

class MoveCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('move', $this->route('category'));
    }

    public function rules(): array
    {
        return [
            // present: لازم الحقل يتبعت. null معناها "انقله للجذر"
            'parent_id' => ['present', 'nullable', 'integer', 'exists:categories,id'],
        ];
    }
}
