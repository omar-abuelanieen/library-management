<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    // بيتنادى بالدور المطلوب: Admin ولا Librarian
    public function create(User $actor, Role $role): bool
    {
        return match ($role) {
            Role::Admin => $actor->can('admins.manage'),
            Role::Librarian => $actor->can('librarians.manage'),
            default => false,
        };
    }

    // الـ Admin يمسح Librarian بس
    public function delete(User $actor, User $target): bool
    {
        return $target->hasRole(Role::Librarian->value)
            && $actor->can('librarians.manage');
    }
}
