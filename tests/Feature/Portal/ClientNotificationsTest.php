<?php

namespace Tests\Feature\Portal;

use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingUpdate;
use App\Services\BookingWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = User::factory()->client()->create();
        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    public function test_status_changes_post_a_message_to_the_owners_portal(): void
    {
        $booking = Booking::factory()->forClient($this->client)->create(['reference' => 'EC-2026-0500']);

        app(BookingWorkflow::class)->confirm($booking, $this->admin, now()->addWeek()->toDateString());

        $notification = $this->client->notifications()->sole();
        $this->assertSame(BookingUpdate::class, $notification->type);
        $this->assertSame('Now Confirmed', $notification->data['title']);
        $this->assertSame('EC-2026-0500', $notification->data['reference']);
    }

    public function test_guest_bookings_create_no_portal_messages(): void
    {
        $booking = Booking::factory()->create(['contact_email' => $this->client->email]);

        app(BookingWorkflow::class)->confirm($booking, $this->admin, now()->addWeek()->toDateString());

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_the_unread_count_appears_in_the_menu_and_opening_the_page_marks_them_read(): void
    {
        $booking = Booking::factory()->forClient($this->client)->create();
        app(BookingWorkflow::class)->proposeAlternative($booking, $this->admin, ['proposed_date' => now()->addWeek()->toDateString(), 'message' => 'Alt']);

        $this->actingAs($this->client)->get(route('client.dashboard'))->assertSee('1<span class="sr-only"> unread</span>', false);

        $this->actingAs($this->client)->get(route('client.notifications.index'))
            ->assertOk()->assertSee('Please respond to our proposal')->assertSee('New');

        $this->assertSame(0, $this->client->unreadNotifications()->count());
        $this->actingAs($this->client)->get(route('client.notifications.index'))->assertDontSee('>New<', false);
    }

    public function test_clients_only_see_their_own_messages(): void
    {
        $other = User::factory()->client()->create();
        app(BookingWorkflow::class)->confirm(Booking::factory()->forClient($other)->create(['reference' => 'EC-2026-0600']), $this->admin, now()->addWeek()->toDateString());

        $this->actingAs($this->client)->get(route('client.notifications.index'))->assertDontSee('EC-2026-0600')->assertSee('No notifications yet');
    }
}
