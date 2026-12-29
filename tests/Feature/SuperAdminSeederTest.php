<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_requires_credentials_and_preserves_existing_passwords(): void
    {
        $email = 'owner@example.test';
        config(['shop.super_admin_email' => $email, 'shop.super_admin_password' => null]);
        $this->seed(SuperAdminSeeder::class);
        $this->assertDatabaseCount('users', 0);

        $password = Str::random(32);
        config(['shop.super_admin_password' => $password]);
        $this->seed(SuperAdminSeeder::class);
        $admin = User::whereEmail($email)->sole();
        $this->assertTrue($admin->isSuperAdmin());
        $this->assertTrue(Hash::check($password, $admin->password));

        config(['shop.super_admin_password' => Str::random(32)]);
        $this->seed(SuperAdminSeeder::class);
        $this->assertTrue(Hash::check($password, $admin->refresh()->password));
    }

    public function test_seeding_never_promotes_a_customer_with_the_same_email(): void
    {
        $user = User::factory()->create();
        config(['shop.super_admin_email' => $user->email, 'shop.super_admin_password' => Str::random(32)]);
        $this->seed(SuperAdminSeeder::class);
        $this->assertFalse($user->refresh()->isSuperAdmin());
    }
}
