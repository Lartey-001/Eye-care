<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\RequestType;
use App\Models\Booking;
use App\Models\NotificationTemplate;
use App\Models\Service;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;

/**
 * Administrator-editable wording for the emails sent to requesters (§4.4 "Notifications").
 *
 * An administrator can replace the subject line and the opening message of each email. Everything
 * else (booking details, schedule, reasons, links, buttons and the signature) is always added by the
 * standard email, so a template cannot break a link or omit required information. Without an active
 * template the standard wording is used.
 *
 * Placeholders are written as {{ reference }}. Values come from booking data typed by members of
 * the public, so in the message they are escaped for Markdown (no injected links or formatting);
 * HTML is escaped by Blade when the email is rendered.
 */
class EmailTemplates
{
    /**
     * Placeholder name => description shown to administrators.
     */
    public const PLACEHOLDERS = [
        'reference' => 'Booking reference, e.g. EC-2026-0042',
        'contact_name' => "Requester's name",
        'organisation' => 'Organisation name (or the requester\'s name for individual requests)',
        'service' => 'Service requested',
        'status' => 'Current status',
        'preferred_date' => 'Preferred date',
        'activity_date' => 'Agreed activity date (blank until scheduled)',
        'company_name' => 'Your organisation name',
    ];

    /**
     * Editable emails: template key => name and when it is sent.
     *
     * @return array<string, array{name: string, sent: string}>
     */
    public static function definitions(): array
    {
        $definitions = [
            'booking.submitted' => ['name' => 'Request received', 'sent' => 'When someone submits a booking request.'],
        ];

        foreach ([BookingStatus::Confirmed, BookingStatus::Scheduled, BookingStatus::Postponed, BookingStatus::Declined, BookingStatus::Cancelled, BookingStatus::DidNotProceed] as $status) {
            $definitions['booking.status_changed.'.$status->value] = [
                'name' => 'Status changed: '.$status->label(),
                'sent' => "When an administrator moves a request to “{$status->label()}”. Any reason given is added below the message.",
            ];
        }

        return $definitions + [
            'booking.alternative_proposed' => ['name' => 'Alternative proposed', 'sent' => 'When an administrator proposes another date. The proposal and the accept/decline buttons are added below the message.'],
            'booking.reminder' => ['name' => 'Activity reminder (requester)', 'sent' => 'Before a scheduled activity. Staff reminders keep the standard wording.'],
            'booking.completed' => ['name' => 'Activity completed', 'sent' => 'When an activity is marked completed. The feedback link is added below the message.'],
        ];
    }

    public static function isEditable(string $key): bool
    {
        return array_key_exists($key, self::definitions());
    }

    public function active(string $key): ?NotificationTemplate
    {
        if (! self::isEditable($key)) {
            return null;
        }

        return NotificationTemplate::where('key', $key)->where('is_active', true)->first();
    }

    /**
     * Use the administrator's subject and opening message, when an active template exists.
     * The view receives the message as $intro.
     */
    public function apply(MailMessage $mail, string $key, Booking $booking): MailMessage
    {
        $template = $this->active($key);

        if ($template === null) {
            return $mail;
        }

        $subject = $this->subject($template->subject, $booking);
        if ($subject !== '') {
            $mail->subject($subject);
        }

        $intro = trim($this->message($template->body, $booking));
        if ($intro !== '') {
            $mail->viewData['intro'] = $intro;
        }

        return $mail;
    }

    /**
     * A subject line: plain text on one line.
     */
    public function subject(string $text, Booking $booking): string
    {
        $subject = $this->replace($text, $this->values($booking));

        return Str::limit(trim((string) preg_replace('/\s+/', ' ', $subject)), 200, '');
    }

    /**
     * The opening message (Markdown written by an administrator) with escaped values.
     */
    public function message(string $text, Booking $booking): string
    {
        $values = array_map(fn (string $value) => self::escapeMarkdown((string) preg_replace('/\s+/', ' ', $value)), $this->values($booking));

        return str_replace("\r\n", "\n", $this->replace($text, $values));
    }

    /**
     * @return array<string, string>
     */
    public function values(Booking $booking): array
    {
        return [
            'reference' => (string) $booking->reference,
            'contact_name' => (string) $booking->contact_name,
            'organisation' => $booking->displayName(),
            'service' => (string) $booking->service?->name,
            'status' => $booking->status->label(),
            'preferred_date' => (string) $booking->preferred_date?->format('l j F Y'),
            'activity_date' => (string) $booking->scheduled_date?->format('l j F Y'),
            'company_name' => (string) config('eyecare.company.name'),
        ];
    }

    /**
     * Placeholder names used in a text that are not recognised, e.g. a typing mistake.
     *
     * @return list<string>
     */
    public static function unknownPlaceholders(string $text): array
    {
        preg_match_all('/\{\{\s*([^}]*?)\s*\}\}/', $text, $matches);

        return array_values(array_unique(array_diff($matches[1], array_keys(self::PLACEHOLDERS))));
    }

    /**
     * Backslash-escape Markdown punctuation so a value is shown literally (CommonMark backslash escapes).
     * HTML special characters are left to Blade's escaping.
     */
    public static function escapeMarkdown(string $value): string
    {
        return (string) preg_replace('/([\\\\`*_{}\[\]()#+\-.!|~])/', '\\\\$1', $value);
    }

    /**
     * An unsaved example booking for previews.
     */
    public function sampleBooking(): Booking
    {
        $booking = new Booking([
            'request_type' => RequestType::School,
            'contact_name' => 'Ama Mensah',
            'organisation_name' => 'Hope Academy',
            'preferred_date' => today()->addWeeks(3),
            'location' => 'Hope Academy, Kumasi',
            'estimated_participants' => 120,
        ]);
        $booking->forceFill([
            'reference' => config('eyecare.booking.reference_prefix', 'EC').'-'.now()->year.'-0042',
            'status' => BookingStatus::Scheduled,
            'scheduled_date' => today()->addWeeks(3),
        ]);
        $booking->setRelation('service', new Service(['name' => 'School eye screening']));

        return $booking;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function replace(string $text, array $values): string
    {
        return (string) preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn (array $match) => $values[$match[1]] ?? $match[0], $text);
    }
}
