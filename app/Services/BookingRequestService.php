<?php

namespace App\Services;

use App\Enums\ActorType;
use App\Enums\BookingStatus;
use App\Enums\RequestType;
use App\Enums\VerificationResult;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingRequestReceived;
use App\Notifications\NewBookingRequestForReview;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Creates booking requests from the public form and handles guest email verification (§4.2, §5 steps 1–2).
 */
class BookingRequestService
{
    public function __construct(
        private BookingReferenceGenerator $references,
        private GuestBookingLinker $linker,
    ) {}

    /**
     * Store a new request as Pending Review, record its first history entry and send the notifications.
     *
     * @param  array{request_type: string, service_id: int|string, preferred_date: string, alternative_date?: ?string, location: string, estimated_participants: int|string, contact_name: string, contact_email: string, contact_phone: string, organisation_name?: ?string, requester_notes?: ?string}  $data
     */
    public function submit(array $data, ?User $client = null): Booking
    {
        $requestType = RequestType::from($data['request_type']);
        $needsEmailVerification = $this->requiresEmailVerification($client);
        $verificationToken = $needsEmailVerification ? Str::random(48) : null;

        $booking = DB::transaction(function () use ($data, $client, $requestType, $verificationToken): Booking {
            $booking = new Booking([
                'request_type' => $requestType,
                'service_id' => $data['service_id'],
                'contact_name' => $data['contact_name'],
                'contact_email' => Str::lower($data['contact_email']),
                'contact_phone' => $data['contact_phone'],
                'organisation_name' => $requestType->isGroup() ? $data['organisation_name'] : null,
                'organisation_type' => $requestType->organisationType(),
                'preferred_date' => $data['preferred_date'],
                'alternative_date' => $data['alternative_date'] ?? null,
                'location' => $data['location'],
                'estimated_participants' => $requestType->isGroup() ? $data['estimated_participants'] : max(1, (int) $data['estimated_participants']),
                'requester_notes' => $data['requester_notes'] ?? null,
            ]);

            $booking->forceFill([
                'reference' => $this->references->next(),
                'user_id' => $client?->id,
                'status' => BookingStatus::PendingReview,
                'status_changed_at' => now(),
                'privacy_accepted_at' => now(),
                'verified_at' => $verificationToken === null ? now() : null,
                'verification_token_hash' => $verificationToken === null ? null : hash('sha256', $verificationToken),
                'verification_sent_at' => $verificationToken === null ? null : now(),
            ])->save();

            $booking->statusHistories()->create([
                'from_status' => null,
                'to_status' => BookingStatus::PendingReview,
                'changed_by' => $client?->id,
                'actor_type' => $client ? ActorType::Client : ActorType::Guest,
                'reason' => null,
            ]);

            return $booking;
        });

        $booking->requesterNotifiable()->notify(new BookingRequestReceived($booking, $verificationToken));

        if ($booking->isVerified()) {
            $this->notifyAdministrators($booking);
        }

        return $booking;
    }

    /**
     * Confirm a guest's email address from the link in their acknowledgement email.
     */
    public function verifyEmail(Booking $booking, string $token): VerificationResult
    {
        // The token is checked first, so a made-up link reveals nothing about the request (not even whether it is
        // already confirmed). The hash of a used token is kept for that check; it cannot confirm anything again.
        if (blank($booking->verification_token_hash) || ! hash_equals($booking->verification_token_hash, hash('sha256', $token))) {
            return VerificationResult::Invalid;
        }

        if ($booking->isVerified()) {
            return VerificationResult::AlreadyVerified;
        }

        if ($booking->verificationExpiresAt()->isPast()) {
            return VerificationResult::Expired;
        }

        $booking->forceFill(['verified_at' => now()])->save();

        $this->linker->linkBooking($booking);
        $this->notifyAdministrators($booking);

        return VerificationResult::Verified;
    }

    /**
     * Send a fresh confirmation link for a request still awaiting email confirmation. The previous link stops
     * working and the new one is valid for the full period. The email always goes to the address on the
     * request, never to an address supplied by whoever asks. Returns false within the cool-down period.
     */
    public function resendVerification(Booking $booking): bool
    {
        if ($booking->isVerified()) {
            return false;
        }

        $cooldown = (int) config('eyecare.booking.guest_verification.resend_cooldown_minutes');
        if ($booking->verification_sent_at !== null && $booking->verification_sent_at->gt(now()->subMinutes($cooldown))) {
            return false;
        }

        $token = Str::random(48);
        $booking->forceFill([
            'verification_token_hash' => hash('sha256', $token),
            'verification_sent_at' => now(),
        ])->save();

        $booking->requesterNotifiable()->notify(new BookingRequestReceived($booking, $token));

        return true;
    }

    /**
     * Guests (and clients whose own address is not confirmed) verify the request's email address,
     * unless guest verification is switched off.
     */
    private function requiresEmailVerification(?User $client): bool
    {
        if (! config('eyecare.booking.guest_verification.enabled')) {
            return false;
        }

        return ! ($client?->hasConfirmedEmail() ?? false);
    }

    private function notifyAdministrators(Booking $booking): void
    {
        Notification::send(User::bookingReviewers()->get(), new NewBookingRequestForReview($booking));
    }
}
