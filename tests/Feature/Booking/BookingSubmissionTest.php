<?php

namespace Tests\Feature\Booking;

use App\Enums\ActorType;
use App\Enums\BookingStatus;
use App\Enums\OrganisationType;
use App\Enums\RequestType;
use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use App\Notifications\BookingRequestReceived;
use App\Notifications\NewBookingRequestForReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingSubmissionTest extends TestCase
{
    use InteractsWithBookingForm, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->fakeTurnstile();
        RateLimiter::clear('booking:127.0.0.1');
        config(['eyecare.booking.guest_verification.enabled' => false]);
    }

    public function test_a_guest_request_is_stored_as_pending_review_with_a_unique_reference(): void
    {
        $this->travelTo('2026-11-20 10:00');
        $data = $this->bookingData();

        $this->post(route('booking.store'), $data)->assertRedirect(route('booking.confirmation'));

        $booking = Booking::sole();
        $this->assertSame('EC-2026-0001', $booking->reference);
        $this->assertSame(BookingStatus::PendingReview, $booking->status);
        $this->assertSame(RequestType::Individual, $booking->request_type);
        $this->assertNull($booking->user_id);
        $this->assertNull($booking->organisation_name);
        $this->assertSame('akosua@example.com', $booking->contact_email);
        $this->assertSame((int) $data['service_id'], $booking->service_id);
        $this->assertSame($data['preferred_date'], $booking->preferred_date->toDateString());
        $this->assertNotNull($booking->privacy_accepted_at);
        $this->assertTrue($booking->isVerified(), 'Guest verification is switched off, so the request goes straight to review.');
    }

    public function test_the_confirmation_page_shows_the_reference_once(): void
    {
        $this->post(route('booking.store'), $this->bookingData());
        $booking = Booking::sole();

        $this->get(route('booking.confirmation'))
            ->assertOk()
            ->assertSee($booking->reference)
            ->assertSee('Thank you, your request has been sent');

        $this->get(route('booking.confirmation'))->assertRedirect(route('booking.create'));
    }

    public function test_the_first_history_entry_is_recorded(): void
    {
        $this->post(route('booking.store'), $this->bookingData());

        $history = Booking::sole()->statusHistories()->sole();
        $this->assertNull($history->from_status);
        $this->assertSame(BookingStatus::PendingReview, $history->to_status);
        $this->assertSame(ActorType::Guest, $history->actor_type);
        $this->assertNull($history->changed_by);
    }

    public function test_the_requester_and_active_administrators_are_notified(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();
        $inactiveAdmin = User::factory()->adminWithTwoFactor()->inactive()->create();
        $client = User::factory()->client()->create();

        $this->post(route('booking.store'), $this->bookingData());
        $booking = Booking::sole();

        Notification::assertSentOnDemand(
            BookingRequestReceived::class,
            fn (BookingRequestReceived $notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === ['akosua@example.com' => 'Akosua Boateng']
                && $notification->booking->is($booking)
                && $notification->verificationToken === null,
        );
        Notification::assertSentTo($admin, NewBookingRequestForReview::class);
        Notification::assertNotSentTo($inactiveAdmin, NewBookingRequestForReview::class);
        Notification::assertNotSentTo($client, NewBookingRequestForReview::class);
    }

    public function test_group_requests_store_organisation_details(): void
    {
        $this->post(route('booking.store'), $this->groupBookingData(['request_type' => 'ngo', 'organisation_name' => 'Vision For All']));

        $booking = Booking::sole();
        $this->assertSame(RequestType::Ngo, $booking->request_type);
        $this->assertSame('Vision For All', $booking->organisation_name);
        $this->assertSame(OrganisationType::Ngo, $booking->organisation_type);
        $this->assertSame(320, $booking->estimated_participants);
    }

    public function test_organisation_fields_are_ignored_for_individual_requests(): void
    {
        $this->post(route('booking.store'), $this->bookingData(['organisation_name' => 'Should not be saved']))->assertSessionHasNoErrors();

        $this->assertNull(Booking::sole()->organisation_name);
        $this->assertNull(Booking::sole()->organisation_type);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidSubmissions(): array
    {
        return [
            'missing request type' => [['request_type' => ''], 'request_type'],
            'unknown request type' => [['request_type' => 'hospital'], 'request_type'],
            'missing service' => [['service_id' => ''], 'service_id'],
            'unknown service' => [['service_id' => 999999], 'service_id'],
            'past preferred date' => [['preferred_date' => '2020-01-01'], 'preferred_date'],
            'today as preferred date' => [['preferred_date' => 'today'], 'preferred_date'],
            'badly formatted date' => [['preferred_date' => '15/12/2026'], 'preferred_date'],
            'alternative same as preferred' => [['alternative_date' => 'same'], 'alternative_date'],
            'missing location' => [['location' => ''], 'location'],
            'zero participants' => [['estimated_participants' => 0], 'estimated_participants'],
            'missing contact name' => [['contact_name' => ''], 'contact_name'],
            'invalid email' => [['contact_email' => 'not-an-email'], 'contact_email'],
            'invalid phone' => [['contact_phone' => 'call me'], 'contact_phone'],
            'privacy not accepted' => [['privacy_accepted' => ''], 'privacy_accepted'],
            'missing spam check' => [['cf-turnstile-response' => ''], 'cf-turnstile-response'],
            'group without organisation name' => [['request_type' => 'school', 'organisation_name' => ''], 'organisation_name'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidSubmissions')]
    public function test_invalid_requests_are_rejected_and_nothing_is_stored(array $overrides, string $field): void
    {
        $data = $this->bookingData();
        if (($overrides['preferred_date'] ?? null) === 'today') {
            $overrides['preferred_date'] = now()->toDateString();
        }
        if (($overrides['alternative_date'] ?? null) === 'same') {
            $overrides['alternative_date'] = $data['preferred_date'];
        }

        $this->from(route('booking.create'))
            ->post(route('booking.store'), array_merge($data, $overrides))
            ->assertRedirect(route('booking.create'))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('bookings', 0);
        Notification::assertNothingSent();
    }

    public function test_inactive_services_cannot_be_requested(): void
    {
        $service = Service::factory()->inactive()->create();

        $this->post(route('booking.store'), $this->bookingData(['service_id' => $service->id]))->assertSessionHasErrors('service_id');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_a_failed_spam_check_is_rejected(): void
    {
        $this->fakeTurnstile(false);

        $this->post(route('booking.store'), $this->bookingData())->assertSessionHasErrors('cf-turnstile-response');

        $this->assertDatabaseCount('bookings', 0);
        Http::assertSent(fn ($request) => $request['response'] === 'test-token' && $request['secret'] === config('services.turnstile.secret_key'));
    }

    public function test_the_spam_check_fails_closed_when_cloudflare_is_unreachable(): void
    {
        $this->fakeTurnstile('unreachable');

        $this->post(route('booking.store'), $this->bookingData())->assertSessionHasErrors('cf-turnstile-response');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_the_spam_check_can_be_switched_off(): void
    {
        config(['services.turnstile.enabled' => false]);
        $this->fakeTurnstile(false);

        $this->post(route('booking.store'), $this->bookingData(['cf-turnstile-response' => null]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('bookings', 1);
        Http::assertNothingSent();
    }

    public function test_submissions_are_rate_limited(): void
    {
        $service = Service::factory()->create();

        // Different requests each time (identical repeats are treated as one request, see GuestBookingJourneyTest).
        foreach (range(1, config('eyecare.booking.rate_limit.per_ten_minutes')) as $attempt) {
            $this->post(route('booking.store'), $this->bookingData(['service_id' => $service->id, 'location' => "Venue {$attempt}"]))->assertRedirect();
        }

        $this->post(route('booking.store'), $this->bookingData(['service_id' => $service->id, 'location' => 'One more venue']))->assertTooManyRequests();
        $this->assertDatabaseCount('bookings', config('eyecare.booking.rate_limit.per_ten_minutes'));
    }

    public function test_workflow_fields_in_the_request_are_ignored(): void
    {
        $client = User::factory()->client()->create();

        $this->post(route('booking.store'), $this->bookingData([
            'status' => 'completed',
            'reference' => 'EC-1999-9999',
            'user_id' => $client->id,
            'verified_at' => null,
            'scheduled_date' => '2026-12-24',
            'admin_notes' => 'injected',
        ]));

        $booking = Booking::sole();
        $this->assertSame(BookingStatus::PendingReview, $booking->status);
        $this->assertNotSame('EC-1999-9999', $booking->reference);
        $this->assertNull($booking->user_id);
        $this->assertNull($booking->scheduled_date);
        $this->assertNull($booking->admin_notes);
    }

    public function test_a_signed_in_client_owns_the_request_and_their_account_email_is_used(): void
    {
        $client = User::factory()->client()->create(['email' => 'efua@example.com']);

        $this->actingAs($client)->post(route('booking.store'), $this->bookingData(['contact_email' => 'someone.else@example.com']));

        $booking = Booking::sole();
        $this->assertTrue($booking->user->is($client));
        $this->assertSame('efua@example.com', $booking->contact_email);
        $this->assertSame(ActorType::Client, $booking->statusHistories()->sole()->actor_type);
        $this->assertSame($client->id, $booking->statusHistories()->sole()->changed_by);
    }

    public function test_the_clients_request_appears_on_their_dashboard_but_not_on_others(): void
    {
        $client = User::factory()->client()->create();
        $otherClient = User::factory()->client()->create();

        $this->actingAs($client)->post(route('booking.store'), $this->bookingData());
        $reference = Booking::sole()->reference;

        $this->actingAs($client)->get(route('client.dashboard'))->assertSee($reference)->assertSee('Pending Review');
        $this->actingAs($otherClient)->get(route('client.dashboard'))->assertDontSee($reference);
    }

    public function test_administrators_submitting_the_form_are_treated_as_guests(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();

        $this->actingAs($admin)->post(route('booking.store'), $this->bookingData());

        $this->assertNull(Booking::sole()->user_id);
        $this->assertSame('akosua@example.com', Booking::sole()->contact_email);
    }
}
