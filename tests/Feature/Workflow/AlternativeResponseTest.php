<?php

namespace Tests\Feature\Workflow;

use App\Enums\AlternativeStatus;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingAlternative;
use App\Models\User;
use App\Notifications\AlternativeProposed;
use App\Notifications\AlternativeResponseReceived;
use App\Services\BookingWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * The requester answers a proposed alternative through the signed link in their email (default for decision 1 of Phase 4).
 */
class AlternativeResponseTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Booking $booking;

    private BookingAlternative $alternative;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->admin = User::factory()->adminWithTwoFactor()->create();
        $this->booking = Booking::factory()->create(['contact_email' => 'adwoa@example.com', 'reference' => 'EC-2026-0101']);
        $this->alternative = app(BookingWorkflow::class)->proposeAlternative($this->booking, $this->admin, [
            'proposed_date' => now()->addMonth()->toDateString(),
            'starts_at' => '10:00',
            'ends_at' => '12:30',
            'venue' => 'Church hall',
            'message' => 'Our team is booked on your preferred date.',
        ]);
    }

    private function signedUrl(string $route, ?\DateTimeInterface $expires = null): string
    {
        return URL::temporarySignedRoute($route, $expires ?? now()->addDays(14), ['alternative' => $this->alternative]);
    }

    public function test_the_email_contains_a_working_signed_link(): void
    {
        Notification::assertSentOnDemand(AlternativeProposed::class, function (AlternativeProposed $notification) {
            $html = $notification->toMail(new \stdClass)->render();
            preg_match('#href="([^"]*book/alternatives/[^"]+)"#', $html, $matches);
            $url = html_entity_decode($matches[1]);

            $this->get($url)->assertOk()->assertSee('We have proposed an alternative')->assertSee('Church hall');

            return true;
        });
    }

    public function test_opening_the_link_shows_the_proposal_without_answering_it(): void
    {
        $this->get($this->signedUrl('booking.alternative.show'))
            ->assertOk()
            ->assertSee('EC-2026-0101')
            ->assertSee('10:00 – 12:30')
            ->assertSee('Our team is booked on your preferred date.')
            ->assertSee('Accept proposal')
            ->assertSee('Decline proposal');

        $this->assertSame(AlternativeStatus::Pending, $this->alternative->fresh()->status);
    }

    public function test_accepting_confirms_the_booking_and_alerts_administrators(): void
    {
        $this->post($this->signedUrl('booking.alternative.accept'))
            ->assertOk()
            ->assertSee('Thank you, you have accepted the proposal');

        $this->assertSame(BookingStatus::Confirmed, $this->booking->fresh()->status);
        $this->assertSame('Church hall', $this->booking->fresh()->venue);
        Notification::assertSentTo($this->admin, AlternativeResponseReceived::class);
    }

    public function test_declining_returns_the_request_for_review_with_the_comment(): void
    {
        $this->post($this->signedUrl('booking.alternative.decline'), ['note' => 'Saturdays only, please.'])
            ->assertOk()
            ->assertSee('You have declined the proposal');

        $this->assertSame(BookingStatus::PendingReview, $this->booking->fresh()->status);
        $this->assertSame('Saturdays only, please.', $this->alternative->fresh()->response_note);
    }

    public function test_a_proposal_cannot_be_answered_twice(): void
    {
        $this->post($this->signedUrl('booking.alternative.accept'));

        $this->post($this->signedUrl('booking.alternative.decline'))
            ->assertOk()
            ->assertSee('This proposal can no longer be answered');

        $this->assertSame(BookingStatus::Confirmed, $this->booking->fresh()->status);
    }

    public function test_a_replaced_proposal_can_no_longer_be_answered(): void
    {
        app(BookingWorkflow::class)->proposeAlternative($this->booking->fresh(), $this->admin, ['proposed_date' => now()->addMonths(2)->toDateString(), 'message' => 'Newer']);

        $this->get($this->signedUrl('booking.alternative.show'))->assertSee('This proposal can no longer be answered')->assertDontSee('Accept proposal');
        $this->post($this->signedUrl('booking.alternative.accept'))->assertSee('This proposal can no longer be answered');

        $this->assertSame(BookingStatus::AwaitingClientResponse, $this->booking->fresh()->status);
    }

    public function test_unsigned_tampered_or_expired_links_are_refused(): void
    {
        $this->get(route('booking.alternative.show', $this->alternative))->assertForbidden();
        $this->post(route('booking.alternative.accept', $this->alternative))->assertForbidden();
        $this->get($this->signedUrl('booking.alternative.show').'x')->assertForbidden();

        $expired = $this->signedUrl('booking.alternative.accept', now()->subMinute());
        $this->post($expired)->assertForbidden();

        $other = BookingAlternative::factory()->create();
        $forged = str_replace('/alternatives/'.$this->alternative->id, '/alternatives/'.$other->id, $this->signedUrl('booking.alternative.accept'));
        $this->post($forged)->assertForbidden();

        $this->assertSame(BookingStatus::AwaitingClientResponse, $this->booking->fresh()->status);
    }

    public function test_the_accept_and_decline_buttons_expire_with_the_link_that_was_opened(): void
    {
        $linkExpiry = now()->addDays(3)->startOfSecond();

        $html = $this->get($this->signedUrl('booking.alternative.show', $linkExpiry))->assertOk()->getContent();

        preg_match_all('#action="([^"]+/(?:accept|decline)[^"]*)"#', $html, $matches);
        $this->assertCount(2, $matches[1]);

        foreach ($matches[1] as $action) {
            parse_str(parse_url(html_entity_decode($action), PHP_URL_QUERY), $query);
            $this->assertSame($linkExpiry->getTimestamp(), (int) $query['expires']);
        }

        $this->travelTo($linkExpiry->copy()->addMinute());
        $this->post(html_entity_decode($matches[1][0]))->assertForbidden();
        $this->assertSame(BookingStatus::AwaitingClientResponse, $this->booking->fresh()->status);
    }

    public function test_the_tracking_page_offers_the_response_link(): void
    {
        $this->post(route('tracking.lookup'), ['reference' => 'EC-2026-0101', 'email' => 'adwoa@example.com'])
            ->assertSee('We are waiting for your answer')
            ->assertSee('Respond to the proposal')
            ->assertSee('book/alternatives/'.$this->alternative->id, false);
    }
}
