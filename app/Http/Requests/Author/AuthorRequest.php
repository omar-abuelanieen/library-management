<?php
namespace App\Http\Requests\Author;

use App\Models\Author;
use Illuminate\Foundation\Http\FormRequest;

class AuthorRequest extends FormRequest
{
    // نفس الـ request للإنشاء والتعديل: لو الـ route فيه {author} يبقى تعديل
    public function authorize(): bool
    {
        $author = $this->route('author');

        return $author
            ? $this->user()->can('update', $author)
            : $this->user()->can('create', Author::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
