<?php
// database/seeders/RoleSeeder.php
namespace Database\Seeders;

use App\Enums\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Role::cases() as $role) {
            RoleModel::findOrCreate($role->value, 'web');
        }

        Permission::findOrCreate('librarians.manage', 'web');
        Permission::findOrCreate('admins.manage', 'web');

        // الـ Admin يدير Librarians بس. admins.manage مش بنديها لأي دور
        RoleModel::findByName(Role::Admin->value, 'web')->syncPermissions(['librarians.manage']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
