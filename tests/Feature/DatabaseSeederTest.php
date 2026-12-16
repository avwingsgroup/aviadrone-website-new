<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * On the server the configuration is cached, so env() returns null there:
     * the seeder must take the administrator from config.
     */
    public function test_it_creates_the_administrator_from_the_site_config(): void
    {
        config([
            'site.seed.admin_email' => 'owner@example.com',
            'site.seed.admin_password' => 'Configured-pass-123',
        ]);

        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'owner@example.com')->sole();
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertTrue(Hash::check('Configured-pass-123', $admin->password));
    }
}
