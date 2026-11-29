<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingStatus;
use App\Enums\DeliveryStatus;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\User;
use App\Notifications\ActivityReminder;
use App\Notifications\BookingRequestReceived;
use App\Notifications\BookingStatusChanged;
use App\Services\EmailTemplates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailTemplatesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    private function template(string $key, string $subject, string $body, bool $active = true): NotificationTemplate
    {
        return NotificationTemplate::factory()->create(['key' => $key, 'subject' => $subject, 'body' => $body, 'is_active' => $active]);
    }

    public function test_an_active_template_replaces_the_subject_and_opening_message(): void
    {
        $booking = Booking::factory()->for(Service::factory()->create(['name' => 'School screening']))->withStatus(BookingStatus::Confirmed)->create(['contact_name' => 'Ama Mensah']);
        $this->template('booking.status_changed.confirmed', 'Good news, {{ contact_name }}: {{ reference }} is confirmed', "We look forward to the **{{ service }}**.\n\nSee you soon.");

        $mail = (new BookingStatusChanged($booking, BookingStatus::Confirmed))->toMail($booking->requesterNotifiable());
        $html = (string) $mail->render();

        $this->assertSame("Good news, Ama Mensah: {$booking->reference} is confirmed", $mail->subject);
        $this->assertMatchesRegularExpression('#We look forward to the <strong[^>]*>School screening</strong>\.#', $html);
        $this->assertStringContainsString('See you soon.', $html);
        $this->assertStringNotContainsString(BookingStatus::Confirmed->requesterMessage(), $html);
        // Standard parts are still included.
        $this->assertStringContainsString(route('tracking.show'), $html);
        $this->assertStringContainsString($booking->reference, $html);
    }

    public function test_without_an_active_template_the_standard_wording_is_used(): void
    {
        $booking = Booking::factory()->create();
        $this->template('booking.submitted', 'Draft subject', 'Draft message', active: false);

        $mail = (new BookingRequestReceived($booking))->toMail($booking->requesterNotifiable());

        $this->assertSame("We have received your screening request {$booking->reference}", $mail->subject);
        $this->assertStringContainsString('We have received your eye-screening request.', (string) $mail->render());
    }

    public function test_values_typed_by_the_public_cannot_inject_links_or_html_into_the_email(): void
    {
        $booking = Booking::factory()->create(['contact_name' => '[Click here](https://evil.test) <script>x</script>']);
        $this->template('booking.submitted', 'Hello {{ contact_name }}', 'Dear {{ contact_name }}, thank you.');

        $html = (string) (new BookingRequestReceived($booking))->toMail($booking->requesterNotifiable())->render();

        $this->assertStringNotContainsString('href="https://evil.test"', $html);
        $this->assertStringNotContainsString('<script>x</script>', $html);
        $this->assertStringContainsString('[Click here](https://evil.test)', $html);
    }

    public function test_standard_emails_also_show_public_values_as_plain_text(): void
    {
        $booking = Booking::factory()->scheduledOn(today()->addDays(2)->toDateString())->create([
            'contact_name' => '[Verify your account](https://evil.test)',
            'location' => '![x](https://evil.test/pixel.png)',
        ]);

        foreach ([
            (new BookingRequestReceived($booking))->toMail($booking->requesterNotifiable()),
            (new BookingStatusChanged($booking, BookingStatus::Scheduled))->toMail($booking->requesterNotifiable()),
            (new ActivityReminder($booking))->toMail(StaffProfile::factory()->create()),
        ] as $mail) {
            $html = (string) $mail->render();
            $this->assertStringNotContainsString('href="https://evil.test"', $html);
            $this->assertStringNotContainsString('<img src="https://evil.test', $html);
        }

        $html = (string) (new BookingRequestReceived($booking))->toMail($booking->requesterNotifiable())->render();
        $this->assertStringContainsString('Thank you, [Verify your account](https://evil.test)', $html);
    }

    public function test_staff_reminders_keep_the_standard_wording(): void
    {
        $booking = Booking::factory()->scheduledOn(today()->addDays(2)->toDateString())->create();
        $staff = StaffProfile::factory()->create();
        $this->template('booking.reminder', 'Custom reminder {{ reference }}', 'Custom reminder text.');

        $requesterMail = (new ActivityReminder($booking))->toMail($booking->requesterNotifiable());
        $staffMail = (new ActivityReminder($booking))->toMail($staff);

        $this->assertSame("Custom reminder {$booking->reference}", $requesterMail->subject);
        $this->assertStringStartsWith('Assignment reminder', $staffMail->subject);
        $this->assertStringNotContainsString('Custom reminder text.', (string) $staffMail->render());
    }

    public function test_subjects_are_kept_on_one_line(): void
    {
        $booking = Booking::factory()->create(['contact_name' => "Ama\r\nBcc: someone@example.com"]);

        $this->assertSame('Hi Ama Bcc: someone@example.com', app(EmailTemplates::class)->subject('Hi {{ contact_name }}', $booking));
    }

    public function test_administrators_can_see_every_editable_email(): void
    {
        $this->template('booking.completed', 'Thanks', 'Thanks again.');

        $response = $this->actingAs($this->admin)->get(route('admin.email-templates.index'))->assertOk();

        foreach (EmailTemplates::definitions() as $definition) {
            $response->assertSee($definition['name']);
        }
        $response->assertSeeInOrder(['Activity completed', 'Custom wording']);
    }

    public function test_wording_can_be_saved_previewed_and_reset(): void
    {
        $key = 'booking.status_changed.scheduled';
        $this->actingAs($this->admin)->get(route('admin.email-templates.edit', $key))->assertOk()->assertSee('{{ reference }}');

        $this->put(route('admin.email-templates.update', $key), [
            'subject' => 'Your screening {{ reference }} is booked',
            'body' => 'Dear {{ contact_name }}, your **{{ service }}** is booked.',
            'is_active' => '1',
        ])->assertRedirect(route('admin.email-templates.edit', $key))->assertSessionHas('success');

        $template = NotificationTemplate::sole();
        $this->assertSame('Status changed: Scheduled', $template->name);
        $this->assertTrue($template->is_active);
        $this->assertSame($this->admin->id, $template->updated_by);

        $this->get(route('admin.email-templates.edit', $key))
            ->assertSee('Custom wording in use')
            ->assertSee('Your screening EC-'.now()->year.'-0042 is booked')
            ->assertSee('<strong>School eye screening</strong>', false);

        $this->delete(route('admin.email-templates.destroy', $key))->assertSessionHas('success');
        $this->assertSame(0, NotificationTemplate::count());

        $this->assertSame(['email_template.updated', 'email_template.reset'], AuditLog::orderBy('id')->pluck('action')->all());
    }

    public function test_wording_can_be_saved_as_a_draft(): void
    {
        $this->actingAs($this->admin)->put(route('admin.email-templates.update', 'booking.submitted'), ['subject' => 'Draft', 'body' => 'Draft body']);

        $this->assertFalse(NotificationTemplate::sole()->is_active);
        $this->assertNull(app(EmailTemplates::class)->active('booking.submitted'));
    }

    public function test_wording_is_validated(): void
    {
        $this->actingAs($this->admin);

        $this->put(route('admin.email-templates.update', 'booking.submitted'), ['subject' => '', 'body' => ''])
            ->assertSessionHasErrors(['subject', 'body']);
        $this->put(route('admin.email-templates.update', 'booking.submitted'), ['subject' => 'Hi {{ name }}', 'body' => 'Ok {{ refernce }}'])
            ->assertSessionHasErrors(['subject' => 'Unknown placeholder: {{ name }}. Use only the placeholders listed.', 'body']);
        $this->put(route('admin.email-templates.update', 'booking.submitted'), ['subject' => "Two\nlines", 'body' => 'Fine'])
            ->assertSessionHasErrors('subject');

        $this->assertSame(0, NotificationTemplate::count());
    }

    public function test_internal_emails_cannot_be_edited(): void
    {
        $this->actingAs($this->admin)->get(route('admin.email-templates.edit', 'booking.new_for_review'))->assertNotFound();
        $this->put(route('admin.email-templates.update', 'booking.new_for_review'), ['subject' => 'x', 'body' => 'y'])->assertNotFound();

        $this->assertSame(0, NotificationTemplate::count());
    }

    public function test_the_email_log_lists_sent_and_failed_emails(): void
    {
        $booking = Booking::factory()->create();
        NotificationLog::factory()->for($booking)->create(['subject' => 'Delivered message', 'recipient_email' => 'ok@example.com', 'status' => DeliveryStatus::Sent]);
        NotificationLog::factory()->for($booking)->create(['subject' => 'Bounced message', 'recipient_email' => 'bad@example.com', 'status' => DeliveryStatus::Failed, 'error' => 'Mailbox unavailable']);

        $this->actingAs($this->admin)->get(route('admin.email-log.index'))
            ->assertOk()
            ->assertSee(['Delivered message', 'Bounced message', 'Mailbox unavailable', $booking->reference, '1 email could not be sent.']);

        $this->get(route('admin.email-log.index', ['status' => 'failed']))->assertSee('Bounced message')->assertDontSee('Delivered message');
        $this->get(route('admin.email-log.index', ['q' => 'ok@example']))->assertSee('Delivered message')->assertDontSee('Bounced message');
        $this->get(route('admin.email-log.index', ['q' => $booking->reference]))->assertSee('Delivered message')->assertSee('Bounced message');
    }

    public function test_clients_cannot_manage_emails(): void
    {
        $this->actingAs(User::factory()->client()->create());

        $this->get(route('admin.email-templates.index'))->assertForbidden();
        $this->get(route('admin.email-log.index'))->assertForbidden();
        $this->put(route('admin.email-templates.update', 'booking.submitted'), ['subject' => 'x', 'body' => 'y'])->assertForbidden();

        $this->assertSame(0, NotificationTemplate::count());
    }
}
