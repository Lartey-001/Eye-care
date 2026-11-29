<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Behaviour while account email verification is switched off (EMAIL_VERIFICATION_ENABLED=false).
 */
class EmailVerificationDisabledTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['eyecare.email_verification.enabled' => false]);
    }

    public function test_registration_sends_no_verification_email_and_opens_the_portal(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'Ama Mensah',
            'email' => 'ama@example.com',
            'password' => 'SecurePass2026',
            'password_confirmation' => 'SecurePass2026',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'ama@example.com')->firstOrFail();

        Notification::assertNothingSent();
        $this->assertNull($user->email_verified_at);
        $this->get(route('dashboard'))->assertRedirect(route('client.dashboard'));
        $this->get(route('client.dashboard'))->assertOk();
    }

    public function test_unverified_clients_can_use_the_client_portal(): void
    {
        $client = User::factory()->client()->unverified()->create();

        $this->actingAs($client)->get(route('client.dashboard'))->assertOk()->assertDontSee('Verified');
    }

    public function test_the_verification_notice_redirects_away_and_resend_sends_nothing(): void
    {
        Notification::fake();
        $client = User::factory()->client()->unverified()->create();

        $this->actingAs($client)->get(route('verification.notice'))->assertRedirect(route('dashboard'));
        $this->actingAs($client)->post(route('verification.send'))->assertRedirect(route('dashboard'));

        Notification::assertNothingSent();
    }

    public function test_switching_off_verification_does_not_mark_addresses_as_confirmed(): void
    {
        $client = User::factory()->client()->unverified()->create();

        $this->assertTrue($client->hasVerifiedEmail());
        $this->assertFalse($client->hasConfirmedEmail());
        $this->assertNull($client->fresh()->email_verified_at);
    }

    public function test_verification_is_enforced_again_when_switched_back_on(): void
    {
        Notification::fake();
        config(['eyecare.email_verification.enabled' => true]);
        $client = User::factory()->client()->unverified()->create();

        $this->actingAs($client)->get(route('client.dashboard'))->assertRedirect(route('verification.notice'));

        $client->sendEmailVerificationNotification();
        Notification::assertSentTo($client, VerifyEmail::class);
    }

    public function test_two_factor_and_role_rules_still_apply_to_administrators(): void
    {
        $admin = User::factory()->admin()->unverified()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertRedirect(route('admin.security.show'));
        $this->actingAs($admin)->get(route('client.dashboard'))->assertForbidden();
    }
}
