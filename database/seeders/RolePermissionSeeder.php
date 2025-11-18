<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect([
            'view dashboard',
            'manage users',
            'manage roles',
            'manage permissions',
            'sap-sync',
        ])->map(fn (string $name) => [
            'name' => $name,
            'guard_name' => config('permission.defaults.guard', 'web'),
        ]);

        $permissions->each(fn (array $attributes) => Permission::firstOrCreate($attributes));

        $superAdmin = Role::firstOrCreate(
            ['name' => 'super-admin', 'guard_name' => config('permission.defaults.guard', 'web')]
        );

        $admin = Role::firstOrCreate(
            ['name' => 'admin', 'guard_name' => config('permission.defaults.guard', 'web')]
        );

        $staff = Role::firstOrCreate(
            ['name' => config('permission.defaults.role', 'staff'), 'guard_name' => config('permission.defaults.guard', 'web')]
        );

        $superAdmin->givePermissionTo(Permission::all());
        $admin->givePermissionTo(['view dashboard', 'manage users', 'manage roles', 'sap-sync']);
        $staff->givePermissionTo(['view dashboard']);
    }
}
