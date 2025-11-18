<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $guard = config('permission.defaults.guard', 'web');

        $permission = Permission::firstOrCreate([
            'name' => 'sap-sync',
            'guard_name' => $guard,
        ]);

        $roles = Role::whereIn('name', ['super-admin', 'admin'])
            ->where('guard_name', $guard)
            ->get();

        foreach ($roles as $role) {
            $role->givePermissionTo($permission);
        }
    }

    public function down(): void
    {
        $permission = Permission::where('name', 'sap-sync')->first();

        if ($permission) {
            DB::table('role_has_permissions')
                ->where('permission_id', $permission->id)
                ->delete();

            $permission->delete();
        }
    }
};

