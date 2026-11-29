<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingRequestReceived;
use App\Notifications\NewBookingRequestForReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Guest email verification before a request enters the review queue (§4.2), with the switch turned on.
 */
class GuestVerificationTest extends TestCase
{
    use InteractsWithBookingForm, RefreshDatabase;

    private ?string $token = null;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->fakeTurnstile();
        config(['eyecare.booking.guest_verification.enabled' => true]);
    }

    private function submitGuestRequest(): Booking
    {
        $this->post(route('booking.store'), $this->bookingData());

        $booking = Booking::sole();

        Notification::assertSentOnDemand(BookingRequestReceived::class, function (BookingRequestReceived $notification) {
            $this->token = $notification->verificationToken;

            return true;
        });

        return $booking;
    }

    public function test_guest_requests_wait_for_email_confirmation_and_admins_are_not_yet_notified(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();

        $booking = $this->submitGuestRequest();

        $this->assertFalse($booking->isVerified());
        $this->assertNotNull($this->token);
        $this->assertSame(hash('sha256', $this->token), $booking->verification_token_hash);
        Notification::assertNotSentTo($admin, NewBookingRequestForReview::class);

        $this->get(route('booking.confirmation'))->assertSee('One more step: confirm your email address');
    }

    public function test_the_acknowledgement_email_contains_the_verification_link(): void
    {
        $booking = $this->submitGuestRequest();

        $mail = (new BookingRequestReceived($booking, $this->token))->toMail(new \stdClass);

        $this->assertStringContainsString(
            route('booking.verify', ['booking' => $booking->reference, 'token' => $this->token]),
            $mail->render(),
        );
    }

    public function test_unverified_requests_are_hidden_from_the_admin_queue(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();
        $booking = $this->submitGuestRequest();

        $this->actingAs($admin)->get(route('admin.bookings.index'))->assertDontSee($booking->reference);
        $this->actingAs($admin)->get(route('admin.bookings.show', $booking))->assertNotFound();
    }

    public function test_the_link_confirms_the_request_and_alerts_administrators(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();
        $booking = $this->submitGuestRequest();

        $this->get(route('booking.verify', ['booking' => $booking->reference, 'token' => $this->token]))
            ->assertOk()
            ->assertSee('Thank you, your email address is confirmed');

        $booking->refresh();
        $this->assertTrue($booking->isVerified());
        // The used token's hash is kept so later checks can tell a genuine link from a made-up one.
        $this->assertSame(hash('sha256', $this->token), $booking->verification_token_hash);
        Notification::assertSentTo($admin, NewBookingRequestForReview::class);

        $this->actingAs($admin)->get(route('admin.bookings.index'))->assertSee($booking->reference);
    }

    public function test_a_made_up_link_for_a_confirmed_request_reveals_nothing(): void
    {
        $booking = $this->submitGuestRequest();
        $this->get(route('booking.verify', ['booking' => $booking->reference, 'token' => $this->token]));

        $this->get(route('booking.verify', ['booking' => $booking->reference, 'token' => str_repeat('x', 48)]))
            ->assertOk()
            ->assertSee('This link is not valid')
            ->assertDontSee('already confirmed')
            ->assertDontSee($booking->reference);
    }

    public function test_opening_the_link_again_reports_it_is_already_confirmed(): void
    {
        $booking = $this->submitGuestRequest();
        $url = route('booking.verify', ['booking' => $booking->reference, 'token' => $this->token]);

        $this->get($url);
        $this->get($url)->assertOk()->assertSee('This request is already confirmed');
    }

    public function test_a_wrong_token_is_refused(): void
    {
        $booking = $this->submitGuestRequest();

        $this->get(route('booking.verify', ['booking' => $booking->reference, 'token' => str_repeat('a', 48)]))
            ->assertOk()
            ->assertSee('This link is not valid');

        $this->assertFalse($booking->fresh()->isVerified());
    }

    public function test_an_unknown_reference_is_refused(): void
    {
        $this->get(route('booking.verify', ['booking' => 'EC-2026-9999', 'token' => str_repeat('a', 48)]))
            ->assertOk()
            ->assertSee('This link is not valid');
    }

    public function test_an_expired_link_is_refused(): void
    {
        $booking = $this->submitGuestRequest();

        $this->travel(config('eyecare.booking.guest_verification.expires_after_days') + 1)->days();

        $this->get(route('booking.verify', ['booking' => $booking->reference, 'token' => $this->token]))
            ->assertSee('This link has expired');

        $this->assertFalse($booking->fresh()->isVerified());
    }

    public function test_malformed_tokens_do_not_match_the_route(): void
    {
        $this->get('/book/verify/EC-2026-0001/short')->assertNotFound();
    }

    public function test_clients_with_a_confirmed_email_skip_verification(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->post(route('booking.store'), $this->bookingData());

        $this->assertTrue(Booking::sole()->isVerified());
    }

    public function test_clients_whose_own_email_is_unconfirmed_must_verify_the_request(): void
    {
        $client = User::factory()->client()->unverified()->create();
        config(['eyecare.email_verification.enabled' => false]);

        $this->actingAs($client)->post(route('booking.store'), $this->bookingData());

        $this->assertFalse(Booking::sole()->isVerified());
    }

    public function test_confirming_links_the_request_to_an_existing_confirmed_client_account(): void
    {
        $client = User::factory()->client()->create(['email' => 'akosua@example.com']);
        $booking = $this->submitGuestRequest();
        $this->assertNull($booking->user_id);

        $this->get(route('booking.verify', ['booking' => $booking->reference, 'token' => $this->token]));

        $this->assertSame($client->id, $booking->fresh()->user_id);
    }
}
