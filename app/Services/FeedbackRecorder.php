<?php

namespace App\Services;

use App\Exceptions\InvalidBookingTransition;
use App\Models\Booking;
use App\Models\Feedback;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Stores the single feedback entry a completed booking may receive (§4.3), from the portal or the signed link.
 */
class FeedbackRecorder
{
    /**
     * @param  array{rating: int|string, comments?: ?string}  $data
     *
     * @throws InvalidBookingTransition when the booking does not accept feedback (not completed, or already given)
     */
    public function record(Booking $booking, array $data, ?User $client = null): Feedback
    {
        if (! $booking->acceptsFeedback()) {
            throw InvalidBookingTransition::because('Feedback can be given once, after the activity has been completed.');
        }

        $feedback = new Feedback([
            'rating' => (int) $data['rating'],
            'comments' => filled($data['comments'] ?? null) ? trim($data['comments']) : null,
        ]);
        $feedback->booking()->associate($booking);
        $feedback->user()->associate($client);

        try {
            $feedback->save();
        } catch (UniqueConstraintViolationException) {
            // Two submissions at the same moment: the database's one-per-booking constraint keeps only the first.
            throw InvalidBookingTransition::because('Feedback for this activity has already been received.');
        }

        return $feedback;
    }
}
