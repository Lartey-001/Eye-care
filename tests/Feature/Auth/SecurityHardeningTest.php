<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Crafted-request attempts against mandatory administrator 2FA, deactivated accounts,
 * role separation and data isolation.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrators_cannot_disable_two_factor_authentication(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();
        $secret = $admin->two_factor_secret;

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('two-factor.disable'))
            ->assertForbidden();

        $admin->refresh();
        $this->assertTrue($admin->hasConfirmedTwoFactor());
        $this->assertSame($secret, $admin->two_factor_secret);
    }

    public function test_administrators_cannot_force_replace_a_confirmed_two_factor_secret(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();
        $secret = $admin->two_factor_secret;
        $recoveryCodes = $admin->two_factor_recovery_codes;

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('two-factor.enable'), ['force' => true])
            ->assertForbidden();

        $admin->refresh();
        $this->assertSame($secret, $admin->two_factor_secret);
        $this->assertSame($recoveryCodes, $admin->two_factor_recovery_codes);
        $this->assertTrue($admin->hasConfirmedTwoFactor());
    }

    public function test_re_enabling_without_force_leaves_a_confirmed_secret_unchanged(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();
        $secret = $admin->two_factor_secret;

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('two-factor.enable'))
            ->assertRedirect();

        $this->assertSame($secret, $admin->fresh()->two_factor_secret);
    }

    public function test_an_unconfirmed_setup_can_be_restarted_with_a_new_secret(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);

        $this->post(route('two-factor.enable'));
        $firstSecret = $admin->fresh()->two_factor_secret;

        $this->post(route('two-factor.enable'), ['force' => true])->assertRedirect();

        $admin->refresh();
        $this->assertNotSame($firstSecret, $admin->two_factor_secret);
        $this->assertFalse($admin->hasConfirmedTwoFactor());
    }

    public function test_clients_may_still_disable_their_own_optional_two_factor_authentication(): void
    {
        $client = User::factory()->client()->withTwoFactor()->create();

        $this->actingAs($client)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('two-factor.disable'))
            ->assertRedirect();

        $this->assertFalse($client->fresh()->hasConfirmedTwoFactor());
    }

    public function test_an_administrator_with_unconfirmed_two_factor_cannot_reach_admin_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);
        $this->post(route('two-factor.enable'));

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.security.show'));
    }

    public function test_an_administrator_with_unconfirmed_two_factor_signs_in_without_a_challenge_but_is_held_at_setup(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->forceFill(['two_factor_secret' => encrypt('UNCONFIRMEDSECRET')])->save();

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.security.show'));
    }

    public function test_a_deactivated_administrator_cannot_reach_the_two_factor_challenge(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->inactive()->create();

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
    }

    public function test_a_deactivated_administrator_with_an_open_session_is_signed_out_of_the_admin_portal(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->inactive()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_a_deactivated_user_cannot_use_account_endpoints_with_an_open_session(): void
    {
        $user = User::factory()->client()->inactive()->create();

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('two-factor.enable'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNull($user->fresh()->two_factor_secret);
    }

    public function test_registration_ignores_attempts_to_set_privileged_attributes(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'Yaw Darko',
            'email' => 'yaw@example.com',
            'password' => 'SecurePass2026',
            'password_confirmation' => 'SecurePass2026',
            'is_active' => '0',
            'email_verified_at' => now()->toDateTimeString(),
            'two_factor_confirmed_at' => now()->toDateTimeString(),
        ]);

        $user = User::where('email', 'yaw@example.com')->firstOrFail();

        $this->assertTrue($user->is_active);
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->two_factor_confirmed_at);
        $this->assertTrue($user->isClient());
    }

    public function test_the_client_portal_shows_only_the_signed_in_clients_details(): void
    {
        $ama = User::factory()->client()->create(['name' => 'Ama Mensah', 'email' => 'ama@example.com']);
        User::factory()->client()->create(['name' => 'Kwame Asante', 'email' => 'kwame@example.com']);

        $this->actingAs($ama)
            ->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee('ama@example.com')
            ->assertDontSee('kwame@example.com')
            ->assertDontSee('Kwame Asante');
    }

    public function test_clients_cannot_open_fortify_two_factor_setup_pages_for_administrators(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('admin.security.show'))
            ->assertForbidden();
    }
}
