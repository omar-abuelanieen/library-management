<?php
namespace App\Services;

use App\Exceptions\ConflictException;
use App\Models\Author;

class AuthorService
{
    public function create(array $data): Author
    {
        return Author::create($data);
    }

    public function update(Author $author, array $data): Author
    {
        $author->update($data);

        return $author;
    }

    public function delete(Author $author): void
    {
        if ($author->titles()->withTrashed()->exists()) {
            throw new ConflictException('An author with titles cannot be deleted.', 'author_has_titles');
        }

        $author->delete();
    }
}
