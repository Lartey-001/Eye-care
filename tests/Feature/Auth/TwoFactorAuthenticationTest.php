<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_signing_in_with_two_factor_enabled_requires_a_code(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));

        $this->assertGuest();
    }

    public function test_two_factor_challenge_page_can_be_rendered(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password']);

        $this->get(route('two-factor.login'))->assertOk()->assertSee('Two-factor verification');
    }

    public function test_a_valid_authenticator_code_completes_sign_in(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password']);

        $this->post(route('two-factor.login.store'), ['code' => $this->currentCodeFor($admin)])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_an_invalid_authenticator_code_is_rejected(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password']);

        $this->post(route('two-factor.login.store'), ['code' => '000000'])
            ->assertRedirect(route('two-factor.login'))
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_a_recovery_code_can_be_used_once(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password']);
        $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-one'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertNotContains('recovery-code-one', $admin->fresh()->recoveryCodes());
    }

    public function test_security_page_requires_recent_password_confirmation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.security.show'))->assertRedirect(route('password.confirm'));
    }

    public function test_administrator_can_set_up_and_confirm_two_factor_authentication(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);

        $this->get(route('admin.security.show'))->assertOk()->assertSee('Set up two-factor authentication');

        $this->post(route('two-factor.enable'))->assertRedirect();
        $admin->refresh();
        $this->assertNotNull($admin->two_factor_secret);
        $this->assertNull($admin->two_factor_confirmed_at);

        $this->get(route('admin.security.show'))->assertOk()->assertSee('Scan this QR code');
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.security.show'));

        $this->from(route('admin.security.show'))
            ->post(route('two-factor.confirm'), ['code' => $this->currentCodeFor($admin)])
            ->assertRedirect(route('admin.security.show'))
            ->assertSessionHas('status', 'two-factor-authentication-confirmed');

        $this->assertTrue($admin->fresh()->hasConfirmedTwoFactor());
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_new_recovery_codes_are_shown_once_and_replace_the_old_ones(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);

        $this->from(route('admin.security.show'))
            ->post(route('two-factor.regenerate-recovery-codes'))
            ->assertRedirect(route('admin.security.show'));

        $newCodes = $admin->fresh()->recoveryCodes();
        $this->assertNotContains('recovery-code-one', $newCodes);

        $this->get(route('admin.security.show'))
            ->assertSee('Save your recovery codes now')
            ->assertSee($newCodes[0]);

        $this->get(route('admin.security.show'))
            ->assertDontSee('Save your recovery codes now')
            ->assertDontSee($newCodes[0]);
    }

    public function test_two_factor_confirmation_rejects_a_wrong_code(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);
        $this->post(route('two-factor.enable'));

        $this->from(route('admin.security.show'))
            ->post(route('two-factor.confirm'), ['code' => '000000'])
            ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');

        $this->assertFalse($admin->fresh()->hasConfirmedTwoFactor());
    }

    private function currentCodeFor(User $user): string
    {
        return app(Google2FA::class)->getCurrentOtp(decrypt($user->fresh()->two_factor_secret));
    }
}
