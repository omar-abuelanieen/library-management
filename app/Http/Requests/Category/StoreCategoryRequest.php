<?php
namespace App\Http\Requests\Category;

use App\Enums\Locale;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Category::class);
    }

    public function rules(): array
    {
        $default = config('translatable.fallback_locale');

        return [
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            // array:en,ar بتسمح بمفاتيح اللغات المدعومة بس
            'translations' => ['required', 'array:'.implode(',', Locale::codes())],
            // اسم اللغة الافتراضية إجباري (هو اللي بنرجعله لما ترجمة تنقص)
            'translations.'.$default.'.name' => ['required', 'string', 'max:255'],
            'translations.*.name' => ['required', 'string', 'max:255'],
        ];
    }
}
