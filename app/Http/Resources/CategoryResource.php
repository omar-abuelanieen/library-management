<?php
// app/Http/Resources/CategoryResource.php
namespace App\Http\Resources;

use App\Http\Resources\Concerns\DescribesTranslation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    use DescribesTranslation;

    public function toArray(Request $request): array
    {
        $translation = $this->getTranslation(null, true);

        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'name' => $translation?->name,
            ...$this->translationInfo($translation),
            'image_url' => $this->getFirstMediaUrl('image') ?: null,
            'children_count' => $this->whenCounted('children'),
            'titles_count' => $this->whenCounted('titles'),
        ];
    }
}
