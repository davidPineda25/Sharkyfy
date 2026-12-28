<?php

namespace Database\Seeders;

use App\Domain\User\Permission as StorePermission;
use App\Domain\User\Role as StoreRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Copies the roles defined in the domain to the database. Safe to run again after editing them. */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (StorePermission::cases() as $permission) {
            Permission::findOrCreate($permission->value, 'web');
        }

        foreach (StoreRole::cases() as $role) {
            Role::findOrCreate($role->value, 'web')
                ->syncPermissions(array_column($role->permissions(), 'value'));
        }
    }
}
