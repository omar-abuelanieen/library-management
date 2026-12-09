<?php
// app/Services/TitleService.php
namespace App\Services;

use App\Enums\AuthorRole;
use App\Exceptions\ConflictException;
use App\Models\Category;
use App\Models\Title;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TitleService
{
    public function create(array $data): Title
    {
        return DB::transaction(function () use ($data) {
            $this->lockCategory($data['category_id']);

            $title = Title::create([
                'category_id' => $data['category_id'],
                'isbn' => $data['isbn'],
            ] + $data['translations']);

            $title->authors()->attach($this->authorRows($data['author_id'], $data['assistant_id'] ?? null));

            return $title;
        });
    }

    public function update(Title $title, array $data): Title
    {
        return DB::transaction(function () use ($title, $data) {
            $title = Title::whereKey($title->id)->lockForUpdate()->firstOrFail();

            if (isset($data['category_id'])) {
                $this->lockCategory($data['category_id']);
            }

            $title->update(Arr::only($data, ['category_id', 'isbn']));

            if (array_key_exists('author_id', $data) || array_key_exists('assistant_id', $data)) {
                [$authorId, $assistantId] = $this->resolveAuthors($title, $data);


                $title->authors()->detach();
                $title->authors()->attach($this->authorRows($authorId, $assistantId));
            }

            return $title;
        });
    }

    public function delete(Title $title): void
    {
        $title->delete();   // soft delete
    }

    private function resolveAuthors(Title $title, array $data): array
    {
        $current = $title->authors()->get()->keyBy(fn ($author) => $author->pivot->role);

        $authorId = $data['author_id'] ?? $current->get(AuthorRole::Author->value)?->id;

        $assistantId = array_key_exists('assistant_id', $data)
            ? $data['assistant_id']
            : $current->get(AuthorRole::Assistant->value)?->id;

        return [$authorId, $assistantId];
    }

    private function authorRows(int|string $authorId, int|string|null $assistantId): array
    {
        $authorId = (int) $authorId;
        $assistantId = $assistantId === null ? null : (int) $assistantId;

        if ($assistantId === $authorId) {
            throw ValidationException::withMessages([
                'assistant_id' => [__('catalogue.assistant_same_as_author')],
            ]);
        }

        $rows = [$authorId => ['role' => AuthorRole::Author->value]];

        if ($assistantId !== null) {
            $rows[$assistantId] = ['role' => AuthorRole::Assistant->value];
        }

        return $rows;
    }

    private function lockCategory(int $categoryId): void
    {
        if (! Category::whereKey($categoryId)->lockForUpdate()->first(['id'])) {
            throw new ConflictException('The category no longer exists.', 'category_not_found');
        }
    }
}
