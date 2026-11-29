<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * FR-BK-11: verified guest requests are linked to a client account registered later with the same verified email.
 */
class GuestBookingLinkingTest extends TestCase
{
    use RefreshDatabase;

    public function test_verifying_an_account_links_earlier_verified_guest_requests_with_the_same_email(): void
    {
        $guestBooking = Booking::factory()->create(['contact_email' => 'kweku@example.com']);
        $unverifiedBooking = Booking::factory()->unverified()->create(['contact_email' => 'kweku@example.com']);
        $otherBooking = Booking::factory()->create(['contact_email' => 'someone@example.com']);
        $client = User::factory()->client()->unverified()->create(['email' => 'kweku@example.com']);

        $this->actingAs($client)->get(URL::temporarySignedRoute(
            'verification.verify',
            now()->addHour(),
            ['id' => $client->id, 'hash' => sha1($client->email)],
        ));

        $this->assertSame($client->id, $guestBooking->fresh()->user_id);
        $this->assertNull($unverifiedBooking->fresh()->user_id, 'A request whose email was never confirmed must not be linked.');
        $this->assertNull($otherBooking->fresh()->user_id);
    }

    public function test_an_account_with_an_unconfirmed_email_never_claims_requests(): void
    {
        $booking = Booking::factory()->create(['contact_email' => 'kweku@example.com']);
        $client = User::factory()->client()->unverified()->create(['email' => 'kweku@example.com']);

        event(new Verified($client));

        $this->assertNull($booking->fresh()->user_id);
    }

    public function test_requests_already_owned_by_someone_are_not_moved(): void
    {
        $owner = User::factory()->client()->create();
        $booking = Booking::factory()->forClient($owner)->create(['contact_email' => 'kweku@example.com']);
        $client = User::factory()->client()->create(['email' => 'kweku@example.com']);

        event(new Verified($client));

        $this->assertSame($owner->id, $booking->fresh()->user_id);
    }

    public function test_administrator_accounts_are_never_linked_to_client_requests(): void
    {
        $booking = Booking::factory()->create(['contact_email' => 'staff@example.com']);
        $admin = User::factory()->admin()->create(['email' => 'staff@example.com']);

        event(new Verified($admin));

        $this->assertNull($booking->fresh()->user_id);
    }
}
