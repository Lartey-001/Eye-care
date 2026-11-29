<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_verified_administrator_without_two_factor(): void
    {
        $this->artisan('app:create-admin', ['--name' => 'Esi Owusu', '--email' => 'Esi@EyeCare.test'])
            ->expectsQuestion('Password', 'StrongAdmin2026')
            ->expectsQuestion('Confirm password', 'StrongAdmin2026')
            ->assertSuccessful();

        $admin = User::where('email', 'esi@eyecare.test')->firstOrFail();

        $this->assertTrue($admin->isAdmin());
        $this->assertNotNull($admin->email_verified_at);
        $this->assertFalse($admin->hasConfirmedTwoFactor());
        $this->assertTrue(Hash::check('StrongAdmin2026', $admin->password));
    }

    public function test_it_rejects_a_weak_password(): void
    {
        $this->artisan('app:create-admin', ['--name' => 'Esi Owusu', '--email' => 'esi@eyecare.test'])
            ->expectsQuestion('Password', 'weak')
            ->expectsQuestion('Confirm password', 'weak')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'esi@eyecare.test']);
    }

    public function test_it_rejects_an_email_that_is_already_registered(): void
    {
        User::factory()->client()->create(['email' => 'esi@eyecare.test']);

        $this->artisan('app:create-admin', ['--name' => 'Esi Owusu', '--email' => 'esi@eyecare.test'])
            ->expectsQuestion('Password', 'StrongAdmin2026')
            ->expectsQuestion('Confirm password', 'StrongAdmin2026')
            ->assertFailed();

        $this->assertFalse(User::where('email', 'esi@eyecare.test')->firstOrFail()->isAdmin());
    }
}
