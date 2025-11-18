<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $superAdminRole = Role::where('name', 'superadmin')->first();
        $staffRole = Role::where('name', config('permission.defaults.role', 'staff'))->first();

        $adminUser = User::factory()->create([
            'name' => 'System Administrator',
            'username' => 'superadmin',
            'email' => 'oman@gmail.com',
        ]);

        if ($superAdminRole) {
            $adminUser->assignRole($superAdminRole);
        }

        $staffUser = User::factory()->create([
            'name' => 'Operations Staff',
            'username' => 'staff',
            'email' => 'staff@example.com',
        ]);

        if ($staffRole) {
            $staffUser->assignRole($staffRole);
        }
    }
}
