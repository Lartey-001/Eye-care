<?php

namespace Tests\Feature\Portal;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\ActivityCompleted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function signedUrl(Booking $booking, string $route = 'feedback.show', ?\DateTimeInterface $expires = null): string
    {
        return URL::temporarySignedRoute($route, $expires ?? now()->addDays(30), ['booking' => $booking->reference]);
    }

    public function test_a_client_can_give_feedback_once_on_a_completed_booking(): void
    {
        $client = User::factory()->client()->create();
        $booking = Booking::factory()->forClient($client)->withStatus(BookingStatus::Completed)->create();

        $this->actingAs($client)->get(route('client.bookings.show', $booking))->assertSee('How would you rate the screening activity?');

        $this->actingAs($client)->post(route('client.bookings.feedback', $booking), ['rating' => 5, 'comments' => 'Very professional team.'])
            ->assertSessionHas('success');

        $feedback = $booking->feedback()->sole();
        $this->assertSame(5, $feedback->rating);
        $this->assertSame($client->id, $feedback->user_id);

        $this->actingAs($client)->get(route('client.bookings.show', $booking))->assertSee('You rated this activity')->assertDontSee('Send feedback');
        $this->actingAs($client)->post(route('client.bookings.feedback', $booking), ['rating' => 1])->assertForbidden();
        $this->assertSame(1, $booking->feedback()->count());
    }

    public function test_feedback_is_only_accepted_after_completion_and_from_the_owner(): void
    {
        $client = User::factory()->client()->create();
        $scheduled = Booking::factory()->forClient($client)->withStatus(BookingStatus::Scheduled)->create();
        $someoneElses = Booking::factory()->forClient(User::factory()->client()->create())->withStatus(BookingStatus::Completed)->create();

        $this->actingAs($client)->post(route('client.bookings.feedback', $scheduled), ['rating' => 4])->assertForbidden();
        $this->actingAs($client)->post(route('client.bookings.feedback', $someoneElses), ['rating' => 4])->assertForbidden();
        $this->assertDatabaseCount('feedback', 0);
    }

    public function test_the_rating_must_be_between_one_and_five(): void
    {
        $client = User::factory()->client()->create();
        $booking = Booking::factory()->forClient($client)->withStatus(BookingStatus::Completed)->create();

        foreach ([0, 6, 'great', null] as $rating) {
            $this->actingAs($client)->from(route('client.bookings.show', $booking))
                ->post(route('client.bookings.feedback', $booking), ['rating' => $rating])->assertSessionHasErrors('rating');
        }

        $this->assertDatabaseCount('feedback', 0);
    }

    public function test_the_thank_you_email_contains_a_working_feedback_link_for_guests(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Completed)->create();

        $html = (new ActivityCompleted($booking))->toMail($booking->requesterNotifiable())->render();
        preg_match('#href="([^"]*/feedback/[^"]+)"#', $html, $matches);

        $this->get(html_entity_decode($matches[1]))->assertOk()->assertSee('How did it go?')->assertSee('Send feedback');
    }

    public function test_a_guest_can_leave_feedback_through_the_signed_link(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Completed)->create();

        $html = $this->get($this->signedUrl($booking))->getContent();
        preg_match('#action="([^"]+/feedback/[^"]+)"#', $html, $matches);

        $this->post(html_entity_decode($matches[1]), ['rating' => 4, 'comments' => 'Good.'])
            ->assertOk()->assertSee('Thank you for your feedback');

        $this->assertSame(4, $booking->feedback()->sole()->rating);
        $this->assertNull($booking->feedback()->sole()->user_id);

        $this->get($this->signedUrl($booking))->assertSee('Feedback for this activity has already been received');
    }

    public function test_feedback_links_must_be_signed_and_unexpired(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Completed)->create();

        $this->get(route('feedback.show', $booking->reference))->assertForbidden();
        $this->post(route('feedback.store', $booking->reference), ['rating' => 5])->assertForbidden();
        $this->get($this->signedUrl($booking, expires: now()->subMinute()))->assertForbidden();

        $other = Booking::factory()->withStatus(BookingStatus::Completed)->create();
        $forged = str_replace($booking->reference, $other->reference, $this->signedUrl($booking, 'feedback.store'));
        $this->post($forged, ['rating' => 1])->assertForbidden();

        $this->assertDatabaseCount('feedback', 0);
    }

    public function test_the_link_explains_when_the_activity_is_not_completed(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Scheduled)->create();

        $this->get($this->signedUrl($booking))->assertOk()->assertSee('Feedback can be given once the activity has been completed');
        $this->post($this->signedUrl($booking, 'feedback.store'), ['rating' => 5])->assertOk();

        $this->assertDatabaseCount('feedback', 0);
    }

    public function test_administrators_see_the_feedback_on_the_booking(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();
        $booking = Booking::factory()->withStatus(BookingStatus::Completed)->create();
        $booking->feedback()->create(['rating' => 3, 'comments' => 'Started late.']);

        $this->actingAs($admin)->get(route('admin.bookings.show', $booking))->assertSee('3 / 5')->assertSee('Started late.');
    }
}
