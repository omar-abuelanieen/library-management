<?php
// app/Http/Requests/Title/TitleTranslationRequest.php
namespace App\Http\Requests\Title;

use Illuminate\Foundation\Http\FormRequest;

class TitleTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageTranslations', $this->route('title'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
