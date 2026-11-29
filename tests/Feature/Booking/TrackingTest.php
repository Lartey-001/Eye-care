<?php

namespace Tests\Feature\Booking;

use App\Enums\ActorType;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('tracking:127.0.0.1');

        $this->booking = Booking::factory()->create([
            'reference' => 'EC-2026-0042',
            'contact_email' => 'yaa@example.com',
            'admin_notes' => 'Internal note: call the head teacher first.',
        ]);
        BookingStatusHistory::factory()->for($this->booking)->create(['to_status' => BookingStatus::PendingReview]);
    }

    public function test_the_tracking_page_renders(): void
    {
        $this->get(route('tracking.show'))->assertOk()->assertSee('Check the status of your request');
    }

    public function test_reference_and_email_show_the_status_and_timeline(): void
    {
        $this->post(route('tracking.lookup'), ['reference' => 'EC-2026-0042', 'email' => 'yaa@example.com'])
            ->assertOk()
            ->assertSee('Request EC-2026-0042')
            ->assertSee('Pending Review')
            ->assertSee('Request received.')
            ->assertSee($this->booking->service->name);
    }

    public function test_reference_and_email_are_matched_case_insensitively_and_trimmed(): void
    {
        $this->post(route('tracking.lookup'), ['reference' => ' ec-2026-0042 ', 'email' => 'YAA@Example.com '])
            ->assertSee('Request EC-2026-0042');
    }

    public function test_a_wrong_email_gives_the_same_answer_as_an_unknown_reference(): void
    {
        $wrongEmail = $this->post(route('tracking.lookup'), ['reference' => 'EC-2026-0042', 'email' => 'attacker@example.com']);
        $unknownReference = $this->post(route('tracking.lookup'), ['reference' => 'EC-2026-9999', 'email' => 'yaa@example.com']);

        $wrongEmail->assertOk()->assertSee('We could not find that request')->assertDontSee('Request EC-2026-0042');
        $unknownReference->assertOk()->assertSee('We could not find that request');
    }

    public function test_internal_details_are_never_shown(): void
    {
        BookingStatusHistory::factory()->for($this->booking)->create([
            'from_status' => BookingStatus::PendingReview,
            'to_status' => BookingStatus::Confirmed,
            'actor_type' => ActorType::Admin,
        ]);

        $this->post(route('tracking.lookup'), ['reference' => 'EC-2026-0042', 'email' => 'yaa@example.com'])
            ->assertDontSee('Internal note')
            ->assertDontSee('By Administrator');
    }

    public function test_unconfirmed_requests_explain_that_email_confirmation_is_needed(): void
    {
        Booking::factory()->unverified()->create(['reference' => 'EC-2026-0050', 'contact_email' => 'kofi@example.com']);

        $this->post(route('tracking.lookup'), ['reference' => 'EC-2026-0050', 'email' => 'kofi@example.com'])
            ->assertSee('Awaiting email confirmation');
    }

    public function test_both_fields_are_required(): void
    {
        $this->from(route('tracking.show'))
            ->post(route('tracking.lookup'), [])
            ->assertRedirect(route('tracking.show'))
            ->assertSessionHasErrors(['reference', 'email']);
    }

    public function test_lookups_are_rate_limited(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->post(route('tracking.lookup'), ['reference' => 'EC-2026-00'.$attempt, 'email' => 'guess@example.com'])->assertOk();
        }

        $this->post(route('tracking.lookup'), ['reference' => 'EC-2026-0042', 'email' => 'yaa@example.com'])->assertTooManyRequests();
    }
}
