<?php

namespace Tests\Feature\Booking;

use App\Models\Service;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Helpers for tests that submit the public booking form.
 */
trait InteractsWithBookingForm
{
    /**
     * Outcome of the faked Cloudflare check: "success", "failure" or "unreachable".
     */
    protected string $turnstileOutcome = 'success';

    private bool $turnstileFaked = false;

    /**
     * Fake Cloudflare's siteverify endpoint. The fake is registered once; later calls only change its outcome.
     */
    protected function fakeTurnstile(bool|string $outcome = true): void
    {
        $this->turnstileOutcome = is_string($outcome) ? $outcome : ($outcome ? 'success' : 'failure');

        if ($this->turnstileFaked) {
            return;
        }

        $this->turnstileFaked = true;

        Http::fake([
            config('services.turnstile.verify_url') => function () {
                if ($this->turnstileOutcome === 'unreachable') {
                    throw new ConnectionException('Network unreachable');
                }

                $success = $this->turnstileOutcome === 'success';

                return Http::response(['success' => $success, 'error-codes' => $success ? [] : ['invalid-input-response']]);
            },
        ]);
    }

    /**
     * A complete, valid individual request. Pass overrides for group requests or invalid input.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function bookingData(array $overrides = []): array
    {
        $service = $overrides['service_id'] ?? Service::factory()->create()->id;

        return array_merge([
            'request_type' => 'individual',
            'service_id' => $service,
            'preferred_date' => now()->addWeeks(2)->toDateString(),
            'alternative_date' => now()->addWeeks(3)->toDateString(),
            'location' => 'Osu, Accra',
            'estimated_participants' => 1,
            'contact_name' => 'Akosua Boateng',
            'contact_email' => 'akosua@example.com',
            'contact_phone' => '+233 24 555 0101',
            'requester_notes' => 'Morning appointments preferred.',
            'privacy_accepted' => '1',
            'cf-turnstile-response' => 'test-token',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function groupBookingData(array $overrides = []): array
    {
        return $this->bookingData(array_merge([
            'request_type' => 'school',
            'organisation_name' => 'Achimota Basic School',
            'estimated_participants' => 320,
        ], $overrides));
    }
}
