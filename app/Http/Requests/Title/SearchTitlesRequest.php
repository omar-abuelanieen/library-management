<?php
namespace App\Http\Requests\Title;

use App\Http\Requests\Pagination\ListCategoriesRequest;

class SearchTitlesRequest extends ListCategoriesRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'name'        => ['sometimes', 'string', 'max:255'],
            'author'      => ['sometimes', 'string', 'max:255'],
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
        ]);
    }
}

