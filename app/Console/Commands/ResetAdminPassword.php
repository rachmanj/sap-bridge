<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ResetAdminPassword extends Command
{
    protected $signature = 'admin:reset-password {username=admin} {password=password}';
    protected $description = 'Reset admin user password';

    public function handle(): int
    {
        $username = $this->argument('username');
        $password = $this->argument('password');

        $user = User::where('username', $username)->first();

        if (!$user) {
            $this->error("User '{$username}' not found!");
            return self::FAILURE;
        }

        $user->password = Hash::make($password);
        $user->save();

        $this->info("Password reset successfully for user '{$username}'!");
        $this->info("Username: {$user->username}");
        $this->info("Email: {$user->email}");
        $this->info("New password: {$password}");

        return self::SUCCESS;
    }
}
