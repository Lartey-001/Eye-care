<?php

namespace Tests\Feature\Booking;

use App\Enums\DeliveryStatus;
use App\Models\Booking;
use App\Models\NotificationLog;
use App\Models\User;
use App\Notifications\BookingRequestReceived;
use App\Notifications\NewBookingRequestForReview;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Events\NotificationFailed;
use RuntimeException;
use Tests\TestCase;

class BookingNotificationsTest extends TestCase
{
    use InteractsWithBookingForm, RefreshDatabase;

    public function test_booking_emails_are_queued_after_the_database_commit(): void
    {
        $notification = new BookingRequestReceived(Booking::factory()->create());

        $this->assertInstanceOf(ShouldQueue::class, $notification);
        $this->assertTrue($notification->afterCommit);
        $this->assertInstanceOf(ShouldQueue::class, new NewBookingRequestForReview(Booking::factory()->create()));
    }

    public function test_the_acknowledgement_contains_the_reference_summary_and_tracking_link(): void
    {
        $booking = Booking::factory()->group()->create(['reference' => 'EC-2026-0077', 'organisation_name' => 'Holy Trinity Church']);

        $mail = (new BookingRequestReceived($booking))->toMail(new AnonymousNotifiable);
        $html = $mail->render();

        $this->assertSame('We have received your screening request EC-2026-0077', $mail->subject);
        $this->assertStringContainsString('EC-2026-0077', $html);
        $this->assertStringContainsString('Holy Trinity Church', $html);
        $this->assertStringContainsString($booking->service->name, $html);
        $this->assertStringContainsString(route('tracking.show'), $html);
        $this->assertStringContainsString('A request is not yet a confirmed booking', $html);
        $this->assertStringNotContainsString('Confirm my email address', $html);
    }

    public function test_the_administrator_alert_links_to_the_request(): void
    {
        $booking = Booking::factory()->create(['reference' => 'EC-2026-0078', 'requester_notes' => 'Wheelchair access needed.']);

        $mail = (new NewBookingRequestForReview($booking))->toMail(User::factory()->admin()->create());
        $html = $mail->render();

        $this->assertStringContainsString('EC-2026-0078', $mail->subject);
        $this->assertStringContainsString(route('admin.bookings.show', $booking), $html);
        $this->assertStringContainsString('Wheelchair access needed.', $html);
    }

    public function test_sent_booking_emails_are_recorded_in_the_notification_log(): void
    {
        $this->fakeTurnstile();
        // Records the request email and the administrators' alert in one step (no email confirmation needed).
        config(['eyecare.booking.guest_verification.enabled' => false]);
        $admin = User::factory()->adminWithTwoFactor()->create(['email' => 'admin@clinic.test']);

        $this->post(route('booking.store'), $this->bookingData())->assertRedirect();
        $booking = Booking::sole();

        $this->assertDatabaseHas('notification_logs', [
            'booking_id' => $booking->id,
            'template_key' => 'booking.submitted',
            'recipient_email' => 'akosua@example.com',
            'status' => DeliveryStatus::Sent->value,
            'subject' => 'We have received your screening request '.$booking->reference,
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'booking_id' => $booking->id,
            'template_key' => 'booking.new_for_review',
            'recipient_email' => 'admin@clinic.test',
            'status' => DeliveryStatus::Sent->value,
        ]);
    }

    public function test_failed_deliveries_are_recorded_with_the_error(): void
    {
        $booking = Booking::factory()->create();
        $notifiable = (new AnonymousNotifiable)->route('mail', 'akosua@example.com');

        event(new NotificationFailed($notifiable, new BookingRequestReceived($booking), 'mail', ['exception' => new RuntimeException('Mailbox unavailable')]));

        $log = NotificationLog::sole();
        $this->assertSame(DeliveryStatus::Failed, $log->status);
        $this->assertSame('Mailbox unavailable', $log->error);
        $this->assertNull($log->sent_at);
    }

    public function test_other_notifications_are_not_logged(): void
    {
        User::factory()->create()->notifyNow(new ResetPassword('token'));

        $this->assertDatabaseCount('notification_logs', 0);
    }
}
