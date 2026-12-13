<?php
// app/Http/Resources/TitleResource.php
namespace App\Http\Resources;

use App\Enums\AuthorRole;
use App\Http\Resources\Concerns\DescribesTranslation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TitleResource extends JsonResource
{
    use DescribesTranslation;

    public function toArray(Request $request): array
    {
        $translation = $this->getTranslation(null, true);

        return [
            'id' => $this->id,
            'isbn' => $this->isbn,
            'name' => $translation?->name,
            'subtitle' => $translation?->subtitle,
            'description' => $translation?->description,
            ...$this->translationInfo($translation),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'author' => $this->when($this->relationLoaded('authors'), fn () => $this->authorWithRole(AuthorRole::Author)),
            'assistant' => $this->when($this->relationLoaded('authors'), fn () => $this->authorWithRole(AuthorRole::Assistant)),
            'created_at' => $this->created_at?->toIso8601String(),
            'cover_url' => $this->getFirstMediaUrl('cover') ?: null,
            'gallery' => $this->getMedia('gallery')->map(fn ($m) => [
                'id'  => $m->id,
                'url' => $m->getUrl(),
            ])->values(),
            'available_copies_count' => (int) ($this->available_copies_count ?? 0),
        ];
    }

    private function authorWithRole(AuthorRole $role): ?AuthorResource
    {
        $author = $this->authors->first(fn ($candidate) => $candidate->pivot->role === $role->value);

        return $author ? new AuthorResource($author) : null;
    }
}
