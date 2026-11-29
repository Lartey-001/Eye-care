<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Server-side verification of a Cloudflare Turnstile token (spam protection, §4.2).
 *
 * Fails closed: a missing secret, a network error or an unexpected response all count as "not verified".
 */
class TurnstileVerifier
{
    public function isEnabled(): bool
    {
        return (bool) config('services.turnstile.enabled');
    }

    public function siteKey(): ?string
    {
        return config('services.turnstile.site_key');
    }

    public function verify(?string $token, ?string $ipAddress = null): bool
    {
        if (! $this->isEnabled()) {
            return true;
        }

        $secret = config('services.turnstile.secret_key');

        if (blank($secret) || blank($token)) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post(config('services.turnstile.verify_url'), array_filter([
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $ipAddress,
                ]));
        } catch (Throwable $exception) {
            Log::warning('Turnstile verification request failed.', ['error' => $exception->getMessage()]);

            return false;
        }

        return $response->successful() && $response->json('success') === true;
    }
}
