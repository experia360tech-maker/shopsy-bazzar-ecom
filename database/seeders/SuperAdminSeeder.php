<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('shop.super_admin_email');
        $password = config('shop.super_admin_password');

        if (blank($email) || blank($password)) {
            $this->command?->warn('Skipping super admin creation. Set SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD to enable it.');

            return;
        }

        User::firstOrCreate(
            ['email' => $email],
            [
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'password' => $password,
                'role' => UserRole::SuperAdmin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
