<?php

namespace Tests\Feature\PublicSite;

use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\BookingRequestReceived;
use App\Services\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_carry_the_company_identity(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<title>AcuVista Eye Care Services</title>', false)
            ->assertSee('AcuVista')
            ->assertSee('Eye Care Services')
            ->assertSeeInOrder(['Clearer Vision,', 'Healthier Lives.'])
            ->assertSee('&copy; '.now()->year.' AcuVista Eye Care Services', false)
            ->assertSee('favicon.svg')
            ->assertDontSee('Laravel');

        $this->get(route('contact'))->assertSee('<title>Contact us · AcuVista Eye Care Services</title>', false);
    }

    public function test_sign_in_client_and_admin_areas_carry_the_company_identity(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('AcuVista')->assertSee('· AcuVista Eye Care Services</title>', false);

        $this->actingAs(User::factory()->client()->create())
            ->get(route('client.dashboard'))->assertOk()->assertSee('AcuVista')->assertDontSee('Laravel');

        $this->actingAs(User::factory()->adminWithTwoFactor()->create())
            ->get(route('admin.dashboard'))->assertOk()->assertSee('AcuVista')->assertDontSee('Laravel');
    }

    public function test_emails_use_the_company_name(): void
    {
        $booking = Booking::factory()->create();

        $html = (string) (new BookingRequestReceived($booking))->toMail($booking->requesterNotifiable())->render();

        $this->assertStringContainsString('AcuVista Eye Care Services', $html);
        $this->assertStringNotContainsString('Laravel', $html);
    }

    public function test_a_configured_logo_image_replaces_the_text_logo(): void
    {
        config(['eyecare.company.logo' => 'images/brand/logo.svg']);

        $this->get(route('home'))->assertSee('src="'.asset('images/brand/logo.svg').'" alt="AcuVista Eye Care Services"', false);
    }

    public function test_the_company_name_and_motto_can_be_changed_in_settings(): void
    {
        Setting::create(['key' => 'company.name', 'value' => 'AcuVista Eye Clinic']);
        Setting::create(['key' => 'company.motto', 'value' => 'See well, live well.']);
        $settings = app(SiteSettings::class);
        $settings->forget();
        $settings->apply();

        $this->assertSame('AcuVista Eye Clinic', config('app.name'), 'Laravel\'s app name follows the company name.');
        $this->get(route('home'))
            ->assertSee('<title>AcuVista Eye Clinic</title>', false)
            ->assertSeeInOrder(['See well,', 'live well.']);
    }
}
