<?php
namespace App\Services;

use App\Models\Title;
use App\Support\CategoryTree;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TitleSearchService
{
    public function search(array $filters, int $perPage): LengthAwarePaginator
    {
        return Title::query()
            ->when($filters['name'] ?? null, fn ($q, $name) => $this->nameMatches($q, $name))
            ->when($filters['author'] ?? null, fn ($q, $author) =>
    $q->whereHas('authors', fn ($a) => $a->where('name', 'like', $this->prefix($author))))
            ->when($filters['category_id'] ?? null, fn ($q, $id) =>
                $q->whereIn('category_id', CategoryTree::subtreeIds((int) $id)))
            ->with(['translations', 'authors', 'category.translations', 'category.media', 'media'])
            ->orderBy('id')
            ->paginate($perPage);
    }

    private function nameMatches($query, string $name)
    {
        $locale   = app()->getLocale();
        $fallback = config('translatable.fallback_locale');
        $like     = $this->prefix($name);

        return $query->where(function ($q) use ($locale, $fallback, $like) {
            $q->whereHas('translations', fn ($t) =>
                $t->where('locale', $locale)->where('name', 'like', $like)
            )
            ->orWhere(fn ($q2) => $q2
                ->whereDoesntHave('translations', fn ($t) => $t->where('locale', $locale))
                ->whereHas('translations', fn ($t) =>
                    $t->where('locale', $fallback)->where('name', 'like', $like)
                )
            );
        });
    }

    private function prefix(string $term): string
    {
        return addcslashes($term, '%_\\').'%';
    }
}
