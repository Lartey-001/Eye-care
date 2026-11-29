<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create an account');
    }

    public function test_new_users_can_register_and_receive_a_verification_email(): void
    {
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'Ama Mensah',
            'email' => 'ama@example.com',
            'password' => 'SecurePass2026',
            'password_confirmation' => 'SecurePass2026',
        ]);

        $user = User::where('email', 'ama@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->email_verified_at);
        $response->assertRedirect(route('dashboard'));
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_passwords_are_stored_hashed_never_in_plain_text(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ama Mensah',
            'email' => 'ama@example.com',
            'password' => 'SecurePass2026',
            'password_confirmation' => 'SecurePass2026',
        ]);

        $storedPassword = User::where('email', 'ama@example.com')->value('password');

        $this->assertNotSame('SecurePass2026', $storedPassword);
        $this->assertTrue(Hash::check('SecurePass2026', $storedPassword));
    }

    public function test_emails_are_stored_in_lowercase(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ama Mensah',
            'email' => 'Ama@Example.COM',
            'password' => 'SecurePass2026',
            'password_confirmation' => 'SecurePass2026',
        ]);

        $this->assertDatabaseHas('users', ['email' => 'ama@example.com']);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function weakPasswords(): array
    {
        return [
            'nine characters (one below minimum)' => ['Short1234'],
            'no numbers' => ['OnlyLettersHere'],
            'no letters' => ['1234567890123'],
        ];
    }

    #[DataProvider('weakPasswords')]
    public function test_weak_passwords_are_rejected(string $password): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ama Mensah',
            'email' => 'ama@example.com',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_confirmation_must_match(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ama Mensah',
            'email' => 'ama@example.com',
            'password' => 'SecurePass2026',
            'password_confirmation' => 'DifferentPass2026',
        ])->assertSessionHasErrors('password');
    }

    public function test_an_email_address_can_only_be_registered_once(): void
    {
        User::factory()->create(['email' => 'ama@example.com']);

        $this->post(route('register.store'), [
            'name' => 'Someone Else',
            'email' => 'ama@example.com',
            'password' => 'SecurePass2026',
            'password_confirmation' => 'SecurePass2026',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
    }
}
