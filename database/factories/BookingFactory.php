<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\RequestType;
use App\Models\Booking;
use App\Models\Organisation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state: a verified individual request awaiting review.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $preferredDate = fake()->dateTimeBetween('+1 week', '+3 months');

        return [
            'reference' => sprintf('EC-%d-%04d', now()->year, fake()->unique()->numberBetween(1, 9999)),
            'user_id' => null,
            'organisation_id' => null,
            'service_id' => Service::factory(),
            'request_type' => RequestType::Individual,
            'status' => BookingStatus::PendingReview,
            'status_changed_at' => now(),
            'contact_name' => fake()->name(),
            'contact_email' => fake()->unique()->safeEmail(),
            'contact_phone' => fake()->numerify('+233 2# ### ####'),
            'organisation_name' => null,
            'organisation_type' => null,
            'preferred_date' => $preferredDate,
            'alternative_date' => null,
            'location' => fake()->city(),
            'estimated_participants' => 1,
            'requester_notes' => null,
            'privacy_accepted_at' => now(),
            'verified_at' => now(),
            'verification_token_hash' => null,
        ];
    }

    /**
     * A guest request whose email address has not yet been verified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'verified_at' => null,
            'verification_token_hash' => hash('sha256', fake()->sha256()),
        ]);
    }

    /**
     * A request owned by a client account, using that account's contact details.
     */
    public function forClient(User $client): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $client->id,
            'contact_name' => $client->name,
            'contact_email' => $client->email,
        ]);
    }

    /**
     * A group request (school, company, church …) with organisation details.
     */
    public function group(RequestType $type = RequestType::School): static
    {
        return $this->state(fn (array $attributes) => [
            'request_type' => $type,
            'organisation_name' => fake()->company(),
            'organisation_type' => $type->organisationType(),
            'estimated_participants' => fake()->numberBetween(20, 400),
        ]);
    }

    public function forOrganisation(Organisation $organisation): static
    {
        return $this->state(fn (array $attributes) => [
            'request_type' => RequestType::from($organisation->type->value),
            'organisation_id' => $organisation->id,
            'organisation_name' => $organisation->name,
            'organisation_type' => $organisation->type,
            'estimated_participants' => fake()->numberBetween(20, 400),
        ]);
    }

    /**
     * Put the booking in a given status, filling the schedule fields that status implies.
     */
    public function withStatus(BookingStatus $status): static
    {
        return $this->state(function (array $attributes) use ($status) {
            $hasSchedule = in_array($status, [BookingStatus::Confirmed, BookingStatus::Scheduled, BookingStatus::Completed, BookingStatus::DidNotProceed], true);
            $isPast = in_array($status, [BookingStatus::Completed, BookingStatus::DidNotProceed], true);

            return [
                'status' => $status,
                'scheduled_date' => $hasSchedule
                    ? ($isPast ? fake()->dateTimeBetween('-2 months', '-1 day') : fake()->dateTimeBetween('+3 days', '+2 months'))
                    : null,
                'starts_at' => $hasSchedule ? '09:00' : null,
                'ends_at' => $hasSchedule ? '13:00' : null,
                'venue' => $hasSchedule ? fake()->streetAddress() : null,
            ];
        });
    }

    public function scheduledOn(string $date, string $startsAt = '09:00', string $endsAt = '13:00'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::Scheduled,
            'scheduled_date' => $date,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'venue' => fake()->streetAddress(),
        ]);
    }
}
