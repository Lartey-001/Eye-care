<?php

namespace Tests\Feature\PublicSite;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function pages(): array
    {
        return [
            'home' => ['home', 'Clearer Vision,'],
            'about' => ['about', 'AcuVista Eye Care Services'],
            'services' => ['services', 'Our screening and eye-health services'],
            'who we serve' => ['who-we-serve', 'Eye care for individuals and groups of every size'],
            'how it works' => ['how-it-works', 'A clear process from request to screening day'],
            'gallery' => ['gallery', 'Our screening activities'],
            'contact' => ['contact', 'Get in touch'],
            'privacy policy' => ['privacy', 'Privacy policy'],
            'terms of use' => ['terms', 'Terms of use'],
        ];
    }

    #[DataProvider('pages')]
    public function test_public_page_renders_for_guests(string $routeName, string $heading): void
    {
        $this->get(route($routeName))
            ->assertOk()
            ->assertSee($heading)
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical" href="'.route($routeName).'">', false)
            ->assertDontSee('noindex');
    }

    #[DataProvider('pages')]
    public function test_public_page_renders_for_signed_in_users(string $routeName, string $heading): void
    {
        $this->actingAs(User::factory()->client()->create())
            ->get(route($routeName))
            ->assertOk()
            ->assertSee('My account')
            ->assertDontSee('>Sign in<', false);
    }

    public function test_navigation_links_to_every_public_section_and_marks_the_current_page(): void
    {
        $response = $this->get(route('services'))->assertOk();

        foreach (['services', 'who-we-serve', 'how-it-works', 'gallery', 'about', 'contact', 'privacy', 'terms', 'login'] as $routeName) {
            $response->assertSee('href="'.route($routeName).'"', false);
        }

        $this->assertMatchesRegularExpression(
            '#href="'.preg_quote(route('services'), '#').'"\s+aria-current="page"#',
            $response->getContent(),
        );
        $this->assertDoesNotMatchRegularExpression(
            '#href="'.preg_quote(route('gallery'), '#').'"\s+aria-current="page"#',
            $response->getContent(),
        );
    }

    public function test_request_a_screening_links_to_the_booking_form(): void
    {
        $this->get(route('home'))
            ->assertSee('Request a screening')
            ->assertSee('href="'.route('booking.create').'"', false)
            ->assertDontSee('subject=screening_request', false);
    }

    public function test_legal_pages_show_a_draft_notice_only_while_configured_as_draft(): void
    {
        $this->get(route('privacy'))->assertSee('This page is a draft pending review');

        config(['eyecare.legal.draft' => false]);

        $this->get(route('privacy'))->assertDontSee('This page is a draft pending review');
        $this->get(route('terms'))->assertDontSee('This page is a draft pending review');
    }

    public function test_company_details_come_from_configuration(): void
    {
        config([
            'eyecare.company.email' => 'hello@clinic.test',
            'eyecare.company.phone' => '+233 30 123 4567',
        ]);

        $this->get(route('contact'))
            ->assertSee('hello@clinic.test')
            ->assertSee('href="tel:+233301234567"', false);
    }
}
