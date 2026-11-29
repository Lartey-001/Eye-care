<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use App\Notifications\BookingRequestReceived;
use App\Notifications\BookingStatusChanged;
use App\Notifications\NewBookingRequestForReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The complete guest journey, end to end: browse, request, confirm email, track, admin review, status update.
 * Guest email confirmation is on (the default).
 */
class GuestBookingJourneyTest extends TestCase
{
    use InteractsWithBookingForm, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->fakeTurnstile();
        RateLimiter::clear('booking:127.0.0.1');
        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    /**
     * The token from the most recent confirmation email sent for a booking.
     */
    private function latestToken(Booking $booking): string
    {
        $token = null;
        Notification::assertSentOnDemand(BookingRequestReceived::class, function (BookingRequestReceived $notification) use ($booking, &$token) {
            if ($notification->booking->is($booking) && $notification->verificationToken !== null) {
                $token = $notification->verificationToken;
            }

            return true;
        });

        return $token;
    }

    private function mailRecipient(object $notifiable): string
    {
        $route = $notifiable->routes['mail'];

        return is_array($route) ? (string) array_key_first($route) : (string) $route;
    }

    private function track(Booking $booking, ?string $email = null): TestResponse
    {
        return $this->post(route('tracking.lookup'), ['reference' => $booking->reference, 'email' => $email ?? $booking->contact_email]);
    }

    public function test_guest_verification_is_on_by_default(): void
    {
        $this->assertTrue(config('eyecare.booking.guest_verification.enabled'));
    }

    public function test_a_guest_completes_the_journey_from_request_to_confirmed_booking(): void
    {
        $service = Service::factory()->create(['name' => 'School eye screening']);

        // 1–2. Browse the website and the services without an account.
        $this->get(route('home'))->assertOk();
        $this->get(route('services'))->assertOk()->assertSee('School eye screening');
        $this->get(route('booking.create', ['service' => $service->slug]))->assertOk();
        $this->assertGuest();

        // 3–5. Submit the request; a confirmation page shows the reference and asks for email confirmation.
        $this->post(route('booking.store'), $this->bookingData(['service_id' => $service->id]))
            ->assertRedirect(route('booking.confirmation'));
        $booking = Booking::sole();

        $this->get(route('booking.confirmation'))
            ->assertOk()
            ->assertSee($booking->reference)
            ->assertSee('One more step: confirm your email address')
            ->assertSee('This is a request, not yet a confirmed booking.');

        // 7. A unique reference; the request is not confirmed automatically and is not yet in the admin queue.
        $this->assertMatchesRegularExpression('/^EC-\d{4}-\d{4}$/', $booking->reference);
        $this->assertSame(BookingStatus::PendingReview, $booking->status);
        $this->assertNull($booking->user_id);
        $this->assertFalse($booking->isVerified());
        Notification::assertNothingSentTo($this->admin);
        $this->actingAs($this->admin)->get(route('admin.bookings.index'))->assertDontSee($booking->reference);
        auth()->logout();

        // The email contains the confirmation link.
        $token = $this->latestToken($booking);
        $mail = (new BookingRequestReceived($booking, $token))->toMail($booking->requesterNotifiable());
        $link = route('booking.verify', ['booking' => $booking->reference, 'token' => $token]);
        $this->assertStringContainsString($link, (string) $mail->render());

        // 8. Tracking before confirmation explains the next step.
        $this->track($booking)->assertOk()->assertSee('Awaiting email confirmation')->assertSee('Send a new confirmation link');

        // 6. Confirm the email address: the request enters the review queue and administrators are alerted.
        $this->get($link)->assertOk()->assertSee('Thank you, your email address is confirmed');
        $this->assertTrue($booking->fresh()->isVerified());
        Notification::assertSentTo($this->admin, NewBookingRequestForReview::class);

        // Administrator: sees it as a guest request, reviews the details and contact information, and confirms it.
        $this->actingAs($this->admin)->get(route('admin.bookings.index', ['source' => 'guest']))
            ->assertSee($booking->reference)
            ->assertSee('Guest');
        $this->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee(['Akosua Boateng', 'mailto:akosua@example.com', 'Guest request', 'Morning appointments preferred.']);

        $agreedDate = now()->addWeeks(2)->toDateString();
        $this->post(route('admin.bookings.confirm', $booking), ['agreed_date' => $agreedDate])->assertSessionHas('success');
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        Notification::assertSentOnDemand(BookingStatusChanged::class, fn ($notification, $channels, $notifiable) => $this->mailRecipient($notifiable) === 'akosua@example.com');
        auth()->logout();

        // The guest tracks the update without an account.
        $this->track($booking)->assertOk()->assertSee('Confirmed')->assertDontSee('Awaiting email confirmation');
    }

    public function test_invalid_submissions_are_rejected_and_nothing_is_stored(): void
    {
        $this->post(route('booking.store'), $this->bookingData([
            'contact_email' => 'not-an-email',
            'contact_phone' => 'call me',
            'preferred_date' => now()->subDay()->toDateString(),
            'privacy_accepted' => null,
            'location' => '',
        ]))->assertSessionHasErrors(['contact_email', 'contact_phone', 'preferred_date', 'privacy_accepted', 'location']);

        $this->assertSame(0, Booking::count());
        Notification::assertNothingSent();
    }

    public function test_submitting_the_same_request_again_does_not_create_a_duplicate(): void
    {
        $service = Service::factory()->create();
        $data = $this->bookingData(['service_id' => $service->id]);

        $this->post(route('booking.store'), $data);
        $this->post(route('booking.store'), $data)->assertRedirect(route('booking.confirmation'));
        $this->post(route('booking.store'), array_merge($data, ['contact_email' => ' AKOSUA@example.com ', 'location' => 'osu,  accra']));

        $this->assertSame(1, Booking::count());
        Notification::assertSentOnDemandTimes(BookingRequestReceived::class, 1);
        $this->get(route('booking.confirmation'))->assertSee(Booking::sole()->reference)->assertSee('You have already sent this request');
    }

    public function test_a_genuinely_different_or_later_request_is_still_accepted(): void
    {
        $service = Service::factory()->create();
        $data = $this->bookingData(['service_id' => $service->id]);

        $this->post(route('booking.store'), $data);
        $this->post(route('booking.store'), array_merge($data, ['preferred_date' => now()->addWeeks(4)->toDateString()]));
        $this->assertSame(2, Booking::count());

        $this->travel(config('eyecare.booking.duplicate_window_minutes') + 1)->minutes();
        $this->post(route('booking.store'), array_merge($data, ['preferred_date' => now()->addWeeks(4)->toDateString()]));
        $this->assertSame(3, Booking::count());
    }

    public function test_the_same_details_from_another_visitor_never_reveal_the_first_request(): void
    {
        $service = Service::factory()->create();
        $data = $this->bookingData(['service_id' => $service->id]);

        $this->post(route('booking.store'), $data);
        $first = Booking::sole();

        // A different browser (new session) sending identical details gets its own, separate request.
        $this->flushSession();
        $this->post(route('booking.store'), $data);

        $this->assertSame(2, Booking::count());
        $this->get(route('booking.confirmation'))->assertDontSee($first->reference);
    }

    public function test_references_are_unique_and_sequential(): void
    {
        $service = Service::factory()->create();

        foreach (['Venue A', 'Venue B', 'Venue C'] as $venue) {
            $this->post(route('booking.store'), $this->bookingData(['service_id' => $service->id, 'location' => $venue]));
        }

        $references = Booking::orderBy('id')->pluck('reference')->all();
        $this->assertCount(3, array_unique($references));
        $year = now()->year;
        $this->assertSame(["EC-{$year}-0001", "EC-{$year}-0002", "EC-{$year}-0003"], $references);
    }

    public function test_a_guest_can_ask_for_a_new_confirmation_link_which_replaces_the_old_one(): void
    {
        $this->post(route('booking.store'), $this->bookingData());
        $booking = Booking::sole();
        $oldToken = $this->latestToken($booking);

        $this->travel(5)->minutes();
        $this->post(route('tracking.resend'), ['reference' => strtolower($booking->reference), 'email' => 'Akosua@Example.com'])
            ->assertOk()
            ->assertSee('We have sent a new confirmation link to akosua@example.com');

        Notification::assertSentOnDemandTimes(BookingRequestReceived::class, 2);
        $newToken = $this->latestToken($booking);
        $this->assertNotSame($oldToken, $newToken);

        $this->get(route('booking.verify', ['booking' => $booking->reference, 'token' => $oldToken]))->assertSee('This link is not valid');
        $this->get(route('booking.verify', ['booking' => $booking->reference, 'token' => $newToken]))->assertSee('Thank you, your email address is confirmed');
    }

    public function test_a_new_link_restarts_the_validity_period_so_an_expired_request_can_still_be_confirmed(): void
    {
        $this->post(route('booking.store'), $this->bookingData());
        $booking = Booking::sole();
        $expiredToken = $this->latestToken($booking);

        $this->travel(config('eyecare.booking.guest_verification.expires_after_days') + 1)->days();
        $this->get(route('booking.verify', ['booking' => $booking->reference, 'token' => $expiredToken]))
            ->assertSee('This link has expired')
            ->assertSee('Get a new link');

        $this->post(route('tracking.resend'), ['reference' => $booking->reference, 'email' => $booking->contact_email]);
        $this->get(route('booking.verify', ['booking' => $booking->reference, 'token' => $this->latestToken($booking)]))
            ->assertSee('Thank you, your email address is confirmed');
    }

    public function test_new_links_have_a_cool_down_and_a_daily_limit(): void
    {
        $this->post(route('booking.store'), $this->bookingData());
        $booking = Booking::sole();
        $pair = ['reference' => $booking->reference, 'email' => $booking->contact_email];

        // Straight after submission: a link was just sent.
        $this->post(route('tracking.resend'), $pair)->assertSee('A confirmation link was sent a moment ago');
        Notification::assertSentOnDemandTimes(BookingRequestReceived::class, 1);

        $sent = 1;
        foreach (range(1, 4) as $attempt) {
            $this->travel(config('eyecare.booking.guest_verification.resend_cooldown_minutes') + 1)->minutes();
            $this->post(route('tracking.resend'), $pair)->assertOk();
            $sent++;
        }
        Notification::assertSentOnDemandTimes(BookingRequestReceived::class, $sent);

        $this->travel(5)->minutes();
        $this->post(route('tracking.resend'), $pair)->assertTooManyRequests();
    }

    public function test_a_new_link_needs_the_matching_email_and_is_only_sent_to_the_address_on_the_request(): void
    {
        $this->post(route('booking.store'), $this->bookingData());
        $booking = Booking::sole();
        $this->travel(5)->minutes();

        $this->post(route('tracking.resend'), ['reference' => $booking->reference, 'email' => 'attacker@example.com'])
            ->assertOk()
            ->assertSee('We could not find that request')
            ->assertDontSee($booking->contact_email);

        Notification::assertSentOnDemandTimes(BookingRequestReceived::class, 1);
        Notification::assertSentOnDemand(BookingRequestReceived::class, fn ($notification, $channels, $notifiable) => $this->mailRecipient($notifiable) === 'akosua@example.com');
    }

    public function test_confirmed_requests_do_not_get_new_links(): void
    {
        $this->post(route('booking.store'), $this->bookingData());
        $booking = Booking::sole();
        $this->get(route('booking.verify', ['booking' => $booking->reference, 'token' => $this->latestToken($booking)]));

        $this->travel(5)->minutes();
        $this->post(route('tracking.resend'), ['reference' => $booking->reference, 'email' => $booking->contact_email])
            ->assertOk()
            ->assertDontSee('Send a new confirmation link');

        Notification::assertSentOnDemandTimes(BookingRequestReceived::class, 1);
    }

    public function test_one_guest_cannot_see_another_guests_booking(): void
    {
        $service = Service::factory()->create();
        $this->post(route('booking.store'), $this->bookingData(['service_id' => $service->id]));
        $this->flushSession();
        $this->post(route('booking.store'), $this->bookingData(['service_id' => $service->id, 'contact_email' => 'kofi@example.com', 'contact_name' => 'Kofi Mensah', 'location' => 'Tema']));
        [$akosua, $kofi] = Booking::orderBy('id')->get()->all();

        // The reference alone, or with someone else's email, reveals nothing.
        $this->track($kofi, 'akosua@example.com')->assertSee('We could not find that request')->assertDontSee('Kofi Mensah')->assertDontSee('Tema');
        $this->post(route('tracking.lookup'), ['reference' => $kofi->reference, 'email' => ''])->assertSessionHasErrors('email');
        $this->get(route('tracking.show', ['reference' => $kofi->reference]))->assertDontSee('Kofi Mensah');

        // Another guest's confirmation token does not work for this request.
        $this->get(route('booking.verify', ['booking' => $kofi->reference, 'token' => $this->latestToken($akosua)]))->assertSee('This link is not valid');
        $this->assertFalse($kofi->fresh()->isVerified());

        // Guests cannot open the client portal or the admin area.
        $this->get(route('client.bookings.show', $kofi))->assertRedirect(route('login'));
        $this->get(route('admin.bookings.show', $kofi))->assertRedirect(route('login'));
    }

    public function test_a_guest_using_a_registered_clients_email_cannot_reach_that_clients_account_or_records(): void
    {
        $client = User::factory()->client()->create(['email' => 'akosua@example.com']);
        $clientBooking = Booking::factory()->forClient($client)->create(['contact_email' => 'akosua@example.com', 'location' => 'Private client venue']);

        $this->post(route('booking.store'), $this->bookingData());
        $guestBooking = Booking::where('id', '!=', $clientBooking->id)->sole();

        $this->assertNull($guestBooking->user_id, 'An unconfirmed guest request is never attached to an account.');
        $this->get(route('booking.confirmation'))->assertDontSee($clientBooking->reference)->assertDontSee('Private client venue');
        $this->get(route('client.bookings.index'))->assertRedirect(route('login'));
    }

    public function test_guest_requests_are_processed_like_client_requests_and_can_be_filtered(): void
    {
        $guestBooking = Booking::factory()->create(['contact_name' => 'Guest Person']);
        $clientBooking = Booking::factory()->forClient(User::factory()->client()->create())->create(['contact_name' => 'Account Person']);

        $this->actingAs($this->admin);
        $this->get(route('admin.bookings.index'))->assertSee(['Guest Person', 'Account Person']);
        $this->get(route('admin.bookings.index', ['source' => 'guest']))->assertSee('Guest Person')->assertDontSee('Account Person');
        $this->get(route('admin.bookings.index', ['source' => 'account']))->assertSee('Account Person')->assertDontSee('Guest Person');

        $this->post(route('admin.bookings.change', [$guestBooking, 'decline']), ['reason' => 'No availability in that week.'])->assertSessionHas('success');
        $this->assertSame(BookingStatus::Declined, $guestBooking->fresh()->status);
        Notification::assertSentOnDemand(BookingStatusChanged::class, fn ($notification) => $notification->reason === 'No availability in that week.');
    }
}
