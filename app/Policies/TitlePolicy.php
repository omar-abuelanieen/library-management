<?php
// app/Policies/TitlePolicy.php
namespace App\Policies;

use App\Models\Title;
use App\Models\User;

class TitlePolicy
{
    public function create(User $user): bool
    {
        return $user->can('titles.manage');
    }

    public function update(User $user, Title $title): bool
    {
        return $user->can('titles.manage');
    }

    public function delete(User $user, Title $title): bool
    {
        return $user->can('titles.manage');
    }

    // ability منفصلة للترجمات: لو احتجت تفصل صلاحيتها بعدين مش هتلمس الـ controllers
    public function manageTranslations(User $user, Title $title): bool
    {
        return $user->can('titles.manage');
    }
}
