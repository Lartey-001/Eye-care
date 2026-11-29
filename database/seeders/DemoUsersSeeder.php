<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demonstration accounts for local development and review. Never runs in production.
 *
 * The password comes from DEMO_USER_PASSWORD in .env so no credential is stored in the code.
 * The demo administrator must still set up two-factor authentication at first sign-in.
 */
class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $password = config('eyecare.demo.user_password');

        if (blank($password)) {
            $this->command?->warn('DEMO_USER_PASSWORD is not set in .env; demo users were not created.');

            return;
        }

        $accounts = [
            ['name' => 'Demo Administrator', 'email' => 'admin@eyecare.test', 'role' => UserRole::Admin],
            ['name' => 'Ama Mensah', 'email' => 'client@eyecare.test', 'role' => UserRole::Client],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrNew(['email' => $account['email']]);
            $user->forceFill([
                'name' => $account['name'],
                'password' => Hash::make($password),
                'email_verified_at' => $user->email_verified_at ?? now(),
                'is_active' => true,
            ])->save();

            $user->syncRoles([$account['role']->value]);
        }

        $this->command?->info('Demo users ready: admin@eyecare.test, client@eyecare.test (password from DEMO_USER_PASSWORD).');
    }
}
