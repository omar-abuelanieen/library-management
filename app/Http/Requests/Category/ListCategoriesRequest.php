<?php
namespace App\Http\Requests\Category;

use App\Http\Requests\Pagination\ListCategoriesRequest as PaginatedRequest;

class ListCategoriesRequest extends PaginatedRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'parent_id' => ['sometimes', 'integer', 'min:1'],
        ]);
    }
}
