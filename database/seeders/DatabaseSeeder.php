<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAdministrator();
        $this->call(ContentSeeder::class);
    }

    /**
     * First administrator, from ADMIN_EMAIL / ADMIN_PASSWORD. If no password
     * is configured a random one is generated and printed once.
     */
    private function seedAdministrator(): void
    {
        $email = config('site.seed.admin_email');
        $configuredPassword = config('site.seed.admin_password');

        if (User::where('email', $email)->exists()) {
            return;
        }

        $password = $configuredPassword ?: Str::password(16, symbols: false);

        User::create([
            'name' => 'Administrator',
            'email' => $email,
            'password' => $password,
            'role' => Role::Admin,
            'is_active' => true,
        ]);

        if (! $configuredPassword) {
            $this->command?->warn("Admin account created: {$email} / {$password}  (change it after first login)");
        }
    }
}
