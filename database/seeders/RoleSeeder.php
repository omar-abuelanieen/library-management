<?php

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

        foreach ([
            'librarians.manage', 'admins.manage',
            'titles.manage', 'authors.manage', 'categories.manage',
            'suppliers.manage', 'purchasing.manage',
            'inventory.adjust', 'inventory.view',
        ] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // admins.manage مش متدّية لأي دور: الـ Super Admin بس بيعدّيها (Gate::before)
        RoleModel::findByName(Role::Admin->value, 'web')->syncPermissions([
            'librarians.manage', 'titles.manage', 'authors.manage', 'categories.manage',
            'suppliers.manage', 'purchasing.manage', 'inventory.adjust', 'inventory.view',
        ]);

        RoleModel::findByName(Role::Librarian->value, 'web')->syncPermissions([
            'titles.manage', 'authors.manage', 'inventory.adjust', 'inventory.view',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
