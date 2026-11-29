<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    public function test_clients_are_listed_and_searchable(): void
    {
        $ama = User::factory()->client()->create(['name' => 'Ama Owusu', 'email' => 'ama@example.com']);
        Booking::factory()->count(2)->forClient($ama)->create();
        User::factory()->client()->inactive()->create(['name' => 'Kofi Mensah']);

        $response = $this->actingAs($this->admin)->get(route('admin.clients.index'))
            ->assertOk()
            ->assertSeeInOrder(['Ama Owusu', '2 bookings', 'Kofi Mensah', 'Deactivated']);
        $this->assertFalse($response->viewData('clients')->contains($this->admin), 'Administrators are not listed as clients.');

        $this->get(route('admin.clients.index', ['q' => 'ama@']))->assertSee('Ama Owusu')->assertDontSee('Kofi Mensah');
        $this->get(route('admin.clients.index', ['status' => 'inactive']))->assertSee('Kofi Mensah')->assertDontSee('Ama Owusu');
    }

    public function test_a_client_page_shows_profile_organisations_and_full_booking_history(): void
    {
        $client = User::factory()->client()->create(['name' => 'Ama Owusu']);
        $client->clientProfile()->create(['phone' => '+233 20 111 2222', 'town_city' => 'Kumasi']);
        $bookings = Booking::factory()->count(3)->forClient($client)->create();
        $hidden = Booking::factory()->unverified()->forClient($client)->create();
        $organisation = Organisation::factory()->create(['name' => 'Hope Academy']);
        $organisation->contacts()->create(['name' => 'Ama Owusu', 'position' => 'Head teacher', 'is_primary' => true])->user()->associate($client)->save();

        $response = $this->actingAs($this->admin)->get(route('admin.clients.show', $client))->assertOk();

        $response->assertSee(['Ama Owusu', '+233 20 111 2222', 'Kumasi', 'Hope Academy', 'Head teacher · Primary contact', 'Booking history (3)']);
        foreach ($bookings as $booking) {
            $response->assertSee($booking->reference);
        }
        $response->assertDontSee($hidden->reference);
    }

    public function test_administrator_accounts_are_not_shown_as_clients(): void
    {
        $this->actingAs($this->admin)->get(route('admin.clients.show', User::factory()->admin()->create()))->assertNotFound();
    }

    public function test_a_client_account_can_be_deactivated_and_reactivated(): void
    {
        $client = User::factory()->client()->create(['remember_token' => 'remember-me']);

        $this->actingAs($this->admin)->patch(route('admin.clients.toggle', $client))
            ->assertRedirect(route('admin.clients.show', $client))
            ->assertSessionHas('success');

        $client->refresh();
        $this->assertFalse($client->is_active);
        $this->assertNull($client->remember_token);
        $this->assertSame('client.deactivated', AuditLog::sole()->action);

        // The deactivated client is signed out on their next request.
        $this->actingAs($client)->get(route('client.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($this->admin)->patch(route('admin.clients.toggle', $client));
        $this->assertTrue($client->fresh()->is_active);
        $this->assertSame('client.reactivated', AuditLog::latest('id')->first()->action);
    }

    public function test_administrator_accounts_cannot_be_deactivated_here(): void
    {
        $otherAdmin = User::factory()->adminWithTwoFactor()->create();

        $this->actingAs($this->admin)->patch(route('admin.clients.toggle', $otherAdmin))->assertNotFound();

        $this->assertTrue($otherAdmin->fresh()->is_active);
    }

    public function test_clients_cannot_see_other_clients(): void
    {
        $client = User::factory()->client()->create();
        $other = User::factory()->client()->create();

        $this->actingAs($client)->get(route('admin.clients.index'))->assertForbidden();
        $this->actingAs($client)->get(route('admin.clients.show', $other))->assertForbidden();
        $this->actingAs($client)->patch(route('admin.clients.toggle', $other))->assertForbidden();

        $this->assertTrue($other->fresh()->is_active);
    }
}
