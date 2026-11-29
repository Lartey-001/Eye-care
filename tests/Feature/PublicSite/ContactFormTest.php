<?php

namespace Tests\Feature\PublicSite;

use App\Enums\ContactSubject;
use App\Mail\ContactEnquiryReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('contact:127.0.0.1');
        config(['eyecare.company.enquiries_email' => 'enquiries@clinic.test']);
    }

    /**
     * @return array<string, string>
     */
    private function validEnquiry(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Kojo Mensah',
            'email' => 'kojo@example.com',
            'phone' => '+233 24 123 4567',
            'organisation' => 'Accra Academy',
            'subject' => ContactSubject::ScreeningRequest->value,
            'message' => 'We would like a screening for 300 pupils next term.',
        ], $overrides);
    }

    public function test_the_subject_can_be_preselected_from_the_link(): void
    {
        $this->get(route('contact', ['subject' => 'screening_request']))
            ->assertOk()
            ->assertSee('<option value="screening_request" selected>', false);
    }

    public function test_a_valid_enquiry_is_emailed_to_the_company_and_not_stored(): void
    {
        Mail::fake();
        $tablesBefore = collect(['bookings', 'users', 'notification_logs'])->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()]);

        $this->post(route('contact.store'), $this->validEnquiry())
            ->assertRedirect(route('contact'))
            ->assertSessionHas('success');

        Mail::assertSent(ContactEnquiryReceived::class, function (ContactEnquiryReceived $mail) {
            return $mail->hasTo('enquiries@clinic.test')
                && $mail->hasReplyTo('kojo@example.com')
                && $mail->topic === ContactSubject::ScreeningRequest
                && str_contains($mail->body, '300 pupils');
        });

        foreach ($tablesBefore as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
    }

    public function test_the_email_contains_the_enquiry_details(): void
    {
        $mail = new ContactEnquiryReceived('Kojo Mensah', 'kojo@example.com', null, null, ContactSubject::General, 'Hello there, a question.');

        $mail->assertSeeInHtml('Kojo Mensah');
        $mail->assertSeeInHtml('General enquiry');
        $mail->assertSeeInHtml('Hello there, a question.');
        $mail->assertHasSubject('Website enquiry: General enquiry — Kojo Mensah');
    }

    public function test_required_fields_are_validated(): void
    {
        Mail::fake();

        $this->from(route('contact'))
            ->post(route('contact.store'), [])
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

        Mail::assertNothingSent();
    }

    public function test_invalid_values_are_rejected(): void
    {
        Mail::fake();

        $this->post(route('contact.store'), $this->validEnquiry([
            'email' => 'not-an-email',
            'phone' => 'call me maybe',
            'subject' => 'made_up_topic',
            'message' => 'short',
        ]))->assertSessionHasErrors(['email', 'phone', 'subject', 'message']);

        Mail::assertNothingSent();
    }

    public function test_input_is_kept_after_a_validation_error(): void
    {
        $this->from(route('contact'))->post(route('contact.store'), $this->validEnquiry(['email' => 'broken']));

        $this->get(route('contact'))
            ->assertSee('value="Kojo Mensah"', false)
            ->assertSee('We would like a screening for 300 pupils next term.');
    }

    public function test_submissions_with_the_honeypot_filled_are_silently_discarded(): void
    {
        Mail::fake();

        $this->post(route('contact.store'), $this->validEnquiry(['website' => 'https://spam.example']))
            ->assertRedirect(route('contact'))
            ->assertSessionHas('success');

        Mail::assertNothingSent();
    }

    public function test_submissions_are_rate_limited(): void
    {
        Mail::fake();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('contact.store'), $this->validEnquiry())->assertRedirect();
        }

        $this->post(route('contact.store'), $this->validEnquiry())->assertTooManyRequests();
        Mail::assertSentCount(5);
    }

    public function test_a_mail_failure_shows_a_friendly_error_and_keeps_the_input(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP unavailable'));

        $this->from(route('contact'))
            ->post(route('contact.store'), $this->validEnquiry())
            ->assertRedirect(route('contact'))
            ->assertSessionHas('error')
            ->assertSessionHasInput('name', 'Kojo Mensah');
    }

    public function test_message_content_is_escaped_on_the_page(): void
    {
        $this->from(route('contact'))->post(route('contact.store'), $this->validEnquiry([
            'name' => '<script>alert(1)</script>',
            'email' => 'broken',
        ]));

        $this->get(route('contact'))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
