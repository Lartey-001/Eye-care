<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBookingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    public function test_administrators_see_verified_requests_newest_first(): void
    {
        $older = Booking::factory()->create(['reference' => 'EC-2026-0001', 'created_at' => now()->subDay()]);
        $newer = Booking::factory()->create(['reference' => 'EC-2026-0002']);
        Booking::factory()->unverified()->create(['reference' => 'EC-2026-0003']);

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSeeInOrder([$newer->reference, $older->reference])
            ->assertDontSee('EC-2026-0003');
    }

    public function test_requests_can_be_filtered_by_status(): void
    {
        Booking::factory()->create(['reference' => 'EC-2026-0001']);
        Booking::factory()->withStatus(BookingStatus::Confirmed)->create(['reference' => 'EC-2026-0002']);

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['status' => 'confirmed']))
            ->assertSee('EC-2026-0002')
            ->assertDontSee('EC-2026-0001');
    }

    public function test_requests_can_be_searched(): void
    {
        Booking::factory()->group()->create(['reference' => 'EC-2026-0001', 'organisation_name' => 'Wesley Girls High School']);
        Booking::factory()->create(['reference' => 'EC-2026-0002', 'contact_name' => 'Kwame Mensah']);

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['q' => 'wesley']))
            ->assertSee('EC-2026-0001')
            ->assertDontSee('EC-2026-0002');

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['q' => '0002']))
            ->assertSee('Kwame Mensah')
            ->assertDontSee('Wesley Girls High School');
    }

    public function test_search_treats_wildcards_literally(): void
    {
        Booking::factory()->create(['reference' => 'EC-2026-0001']);

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['q' => '%']))
            ->assertSee('No requests match these filters');
    }

    public function test_the_detail_page_shows_the_request_history_and_emails(): void
    {
        $booking = Booking::factory()->group()->create(['requester_notes' => 'Two sessions please.']);
        BookingStatusHistory::factory()->for($booking)->create();
        NotificationLog::factory()->for($booking)->create(['subject' => 'We have received your screening request', 'recipient_email' => $booking->contact_email]);

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee($booking->reference)
            ->assertSee($booking->organisation_name)
            ->assertSee('Two sessions please.')
            ->assertSee('Request received.')
            ->assertSee('We have received your screening request')
            ->assertSee('Guest request');
    }

    public function test_the_dashboard_counts_requests_waiting_for_review(): void
    {
        Booking::factory()->count(2)->create();
        Booking::factory()->withStatus(BookingStatus::Confirmed)->create();
        Booking::factory()->unverified()->create();

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertSeeInOrder(['Pending review', '2', 'Awaiting client response', '0', 'All booking requests', '3']);
    }

    public function test_clients_cannot_open_the_admin_booking_pages(): void
    {
        $client = User::factory()->client()->create();
        $booking = Booking::factory()->forClient($client)->create();

        $this->actingAs($client)->get(route('admin.bookings.index'))->assertForbidden();
        $this->actingAs($client)->get(route('admin.bookings.show', $booking))->assertForbidden();
    }

    public function test_administrators_without_two_factor_are_sent_to_set_it_up(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.bookings.index'))->assertRedirect(route('admin.security.show'));
    }

    public function test_the_booking_policy_allows_owners_and_staff_only(): void
    {
        $owner = User::factory()->client()->create();
        $stranger = User::factory()->client()->create();
        $booking = Booking::factory()->forClient($owner)->create();
        $guestBooking = Booking::factory()->create();

        $this->assertTrue($owner->can('view', $booking));
        $this->assertFalse($stranger->can('view', $booking));
        $this->assertFalse($owner->can('view', $guestBooking));
        $this->assertTrue($this->admin->can('view', $booking));
        $this->assertTrue($this->admin->can('viewAny', Booking::class));
        $this->assertFalse($owner->can('viewAny', Booking::class));
    }
}
