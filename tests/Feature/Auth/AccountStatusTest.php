<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_deactivated_accounts_cannot_sign_in(): void
    {
        $user = User::factory()->client()->inactive()->create();

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'This account has been deactivated. Please contact the administrator.']);

        $this->assertGuest();
    }

    public function test_deactivated_status_is_not_revealed_for_a_wrong_password(): void
    {
        $user = User::factory()->client()->inactive()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
    }

    public function test_a_user_deactivated_during_a_session_is_signed_out(): void
    {
        $user = User::factory()->client()->create();
        $this->actingAs($user);

        $user->forceFill(['is_active' => false])->save();

        $this->get(route('client.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_last_sign_in_time_is_recorded(): void
    {
        $user = User::factory()->client()->create();
        $this->assertNull($user->last_login_at);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        $this->assertNotNull($user->fresh()->last_login_at);
    }
}
