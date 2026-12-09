<?php
namespace App\Policies;

use App\Models\Author;
use App\Models\User;

class AuthorPolicy
{
    public function create(User $user): bool
    {
        return $user->can('authors.manage');
    }

    public function update(User $user, Author $author): bool
    {
        return $user->can('authors.manage');
    }

    public function delete(User $user, Author $author): bool
    {
        return $user->can('authors.manage');
    }
}
