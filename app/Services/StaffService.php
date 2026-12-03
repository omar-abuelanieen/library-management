<?php
// app/Services/StaffService.php
namespace App\Services;

use App\Enums\Role;
use App\Exceptions\ConflictException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StaffService
{
    public function superAdminExists(): bool
    {
        return User::role(Role::SuperAdmin->value)->exists();
    }

    public function createSuperAdmin(array $data): User
    {
        return DB::transaction(function () use ($data) {
            if ($this->superAdminExists()) {
                throw new ConflictException('A Super Admin already exists.', 'super_admin_exists');
            }

            return $this->createWithRole($data, Role::SuperAdmin);
        });
    }

    public function create(array $data, Role $role): User
    {
        return DB::transaction(fn () => $this->createWithRole($data, $role));
    }

    public function delete(User $target): void
    {
        DB::transaction(function () use ($target) {
            if ($target->hasRole(Role::SuperAdmin->value)) {
                // lock على صفوف الـ Super Admins عشان لو اتنين مسحوا بعض في نفس اللحظة
                // مايعدّوش الاتنين ونبقى من غير ولا واحد
                $count = User::role(Role::SuperAdmin->value)->lockForUpdate()->pluck('id')->count();

                if ($count <= 1) {
                    throw new ConflictException('The last Super Admin cannot be removed.', 'last_super_admin');
                }
            }

            $target->tokens()->delete(); // الحساب المحذوف ميفضلش عنده توكنات شغالة
            $target->delete();           // soft delete
        });
    }

    private function createWithRole(array $data, Role $role): User
    {
        $user = User::create($data);
        $user->assignRole($role->value);

        return $user;
    }
}
