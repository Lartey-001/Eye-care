<?php

namespace Tests\Feature\Booking;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_form_renders_all_five_steps_with_active_services(): void
    {
        Service::factory()->create(['name' => 'Vision screening']);
        Service::factory()->inactive()->create(['name' => 'Paused service']);

        $this->get(route('booking.create'))
            ->assertOk()
            ->assertSee('data-module="booking-form"', false)
            ->assertSeeInOrder(['Who is the screening for?', 'Which service would you like?', 'When and where?', 'Your contact details', 'Review and send'])
            ->assertSee('Vision screening')
            ->assertDontSee('Paused service')
            ->assertSee('NGO')
            ->assertSee('I have read the privacy notice');
    }

    public function test_the_spam_check_widget_is_shown_when_enabled(): void
    {
        Service::factory()->create();

        // The widget is rendered by the turnstile module, which loads Cloudflare's script on first use of the form.
        $this->get(route('booking.create'))
            ->assertSee('class="cf-turnstile" data-module="turnstile" data-sitekey="'.config('services.turnstile.site_key').'"', false)
            ->assertDontSee('challenges.cloudflare.com/turnstile/v0/api.js', false);

        config(['services.turnstile.enabled' => false]);

        $this->get(route('booking.create'))->assertDontSee('cf-turnstile', false);
    }

    public function test_a_service_can_be_preselected_by_slug(): void
    {
        $service = Service::factory()->create(['slug' => 'vision-screening']);
        Service::factory()->create(['slug' => 'other-service']);

        $content = $this->get(route('booking.create', ['service' => 'vision-screening']))->getContent();

        $this->assertMatchesRegularExpression('#value="'.$service->id.'"\s+data-label="[^"]*"\s+checked#', $content);
        $this->assertSame(1, preg_match_all('#name="service_id"[^>]*checked#s', $content));
    }

    public function test_signed_in_clients_see_their_details_and_cannot_change_the_email(): void
    {
        Service::factory()->create();
        $client = User::factory()->client()->create(['name' => 'Efua Owusu', 'email' => 'efua@example.com']);

        $this->actingAs($client)
            ->get(route('booking.create'))
            ->assertSee('You are signed in as')
            ->assertSee('value="Efua Owusu"', false)
            ->assertSee('value="efua@example.com"', false)
            ->assertSee('readonly', false);
    }

    public function test_without_services_visitors_are_directed_to_contact_us(): void
    {
        $this->get(route('booking.create'))
            ->assertOk()
            ->assertSee('Online requests are not available right now')
            ->assertDontSee('data-module="booking-form"', false);
    }

    public function test_request_buttons_across_the_site_now_open_the_booking_form(): void
    {
        $this->get(route('home'))->assertSee('href="'.route('booking.create').'"', false);
    }
}
