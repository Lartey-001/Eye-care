<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_clients_are_sent_to_the_client_portal_after_sign_in(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get(route('dashboard'))->assertRedirect(route('client.dashboard'));
    }

    public function test_administrators_are_sent_to_the_admin_portal_after_sign_in(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_users_without_a_role_are_refused(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
    }

    public function test_clients_can_open_the_client_portal(): void
    {
        $client = User::factory()->client()->create(['name' => 'Ama Mensah']);

        $this->actingAs($client)
            ->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee('Welcome, Ama');
    }

    public function test_clients_cannot_open_any_admin_page(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($client)->get(route('admin.security.show'))->assertForbidden();
    }

    public function test_administrators_cannot_open_the_client_portal(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();

        $this->actingAs($admin)->get(route('client.dashboard'))->assertForbidden();
    }

    public function test_guests_are_redirected_to_sign_in(): void
    {
        $this->get(route('client.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_unverified_clients_must_verify_their_email_first(): void
    {
        $client = User::factory()->client()->unverified()->create();

        $this->actingAs($client)->get(route('client.dashboard'))->assertRedirect(route('verification.notice'));
    }

    public function test_administrators_without_two_factor_are_sent_to_set_it_up(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.security.show'))
            ->assertSessionHas('warning');
    }

    public function test_administrators_with_two_factor_can_open_the_admin_dashboard(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();
        User::factory()->client()->count(3)->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Registered clients')
            ->assertSee('3');
    }
}
