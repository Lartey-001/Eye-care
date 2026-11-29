<?php

namespace Tests\Feature\PublicSite;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingAlternative;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapAndSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_lists_the_public_pages_as_xml(): void
    {
        $response = $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml, 'Sitemap is not well-formed XML');

        $locations = [];
        foreach ($xml->url as $url) {
            $locations[] = (string) $url->loc;
        }

        foreach (['home', 'services', 'who-we-serve', 'how-it-works', 'gallery', 'about', 'contact', 'privacy', 'terms'] as $routeName) {
            $this->assertContains(route($routeName), $locations);
        }
    }

    public function test_sitemap_excludes_private_areas(): void
    {
        $content = $this->get(route('sitemap'))->getContent();

        $this->assertStringNotContainsString('/admin', $content);
        $this->assertStringNotContainsString('/account', $content);
        $this->assertStringNotContainsString('/login', $content);
    }

    public function test_public_pages_have_unique_titles(): void
    {
        $titles = collect(['home', 'about', 'services', 'who-we-serve', 'how-it-works', 'gallery', 'contact', 'privacy', 'terms'])
            ->map(function (string $routeName) {
                preg_match('/<title>(.*?)<\/title>/s', $this->get(route($routeName))->getContent(), $matches);

                return trim($matches[1] ?? '');
            });

        $this->assertCount($titles->count(), $titles->unique());
        $this->assertNotContains('', $titles->all());
    }

    public function test_private_pages_are_not_indexable(): void
    {
        $this->get(route('login'))->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->actingAs(User::factory()->client()->create())
            ->get(route('client.dashboard'))
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_pages_reached_through_private_links_are_not_indexed_and_do_not_repeat_the_link(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::AwaitingClientResponse)->create(['verification_token_hash' => hash('sha256', 'secret-token')]);
        $alternative = BookingAlternative::factory()->for($booking)->create();
        $completed = Booking::factory()->withStatus(BookingStatus::Completed)->create();

        $privateUrls = [
            route('booking.verify', ['booking' => $booking->reference, 'token' => str_repeat('a', 48)]),
            $alternative->responseUrl(),
            $completed->feedbackUrl(),
        ];

        foreach ($privateUrls as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
                ->assertDontSee('rel="canonical"', false)
                ->assertDontSee('og:url', false);
        }

        // Public pages stay indexable.
        $this->get(route('services'))->assertDontSee('noindex', false)->assertSee('rel="canonical"', false);
    }
}
