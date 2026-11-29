<?php

namespace Tests\Feature\PublicSite;

use App\Models\Service;
use Database\Seeders\ServicesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_active_services_in_display_order_with_their_details(): void
    {
        Service::factory()->create([
            'name' => 'Vision screening',
            'summary' => 'Visual acuity testing.',
            'typical_duration_minutes' => 120,
            'max_participants' => 300,
            'sort_order' => 20,
        ]);
        Service::factory()->create(['name' => 'General eye screening', 'sort_order' => 10]);

        $this->get(route('services'))
            ->assertOk()
            ->assertSeeInOrder(['General eye screening', 'Vision screening'])
            ->assertSee('Visual acuity testing.')
            ->assertSee('About 2 hours')
            ->assertSee('Up to 300 people');
    }

    public function test_inactive_and_deleted_services_are_not_listed(): void
    {
        Service::factory()->inactive()->create(['name' => 'Paused service']);
        Service::factory()->create(['name' => 'Retired service'])->delete();

        $this->get(route('services'))
            ->assertDontSee('Paused service')
            ->assertDontSee('Retired service')
            ->assertSee('Tell us what your school needs')
            ->assertDontSee('listed here soon');
    }

    public function test_core_services_have_their_icon_and_an_enquiry_link_that_preselects_the_service(): void
    {
        Service::factory()->create(['name' => 'Colour Vision Testing', 'slug' => 'colour-vision-testing']);

        $this->get(route('services'))
            ->assertSee('Core Screening Services')
            ->assertSee('Enquire about this service')
            ->assertSee(route('booking.create', ['service' => 'colour-vision-testing']), false)
            ->assertSee('M4.098 19.902', false);
    }

    public function test_the_seeded_catalogue_shows_both_categories_with_the_client_wording(): void
    {
        $this->seed(ServicesSeeder::class);

        $response = $this->get(route('services'))->assertOk()
            ->assertSeeInOrder(['Core Screening Services', 'Visual Acuity Assessment', 'Anterior and Posterior Eye Examination', 'Data and Reporting Services', 'Instant Results Dashboard', 'Referral Letters', 'Progress Tracking', 'Analytics and Insights'])
            ->assertSee('Evaluates how clearly students can see at different distances using standardised vision charts.')
            ->assertSee('subject to appropriate clinical evaluation.')
            ->assertSee(route('contact', ['subject' => 'partnership']), false);

        foreach (config('eyecare.data_services') as $item) {
            $response->assertSee($item['text']);
        }
    }

    public function test_it_states_that_screening_is_not_a_diagnosis(): void
    {
        $this->get(route('services'))->assertSee('Screening results are not a diagnosis');
    }
}
