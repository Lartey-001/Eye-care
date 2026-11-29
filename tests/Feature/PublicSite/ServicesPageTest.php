<?php

namespace Tests\Feature\PublicSite;

use App\Models\Service;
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
            ->assertSee('Tell us what your group needs')
            ->assertDontSee('listed here soon');
    }

    public function test_each_card_has_its_icon_and_an_enquiry_link_that_preselects_the_service(): void
    {
        Service::factory()->create(['name' => 'School Eye Screening Programmes', 'slug' => 'school-eye-screening']);

        $this->get(route('services'))
            ->assertSee('Enquire about this service')
            ->assertSee(route('booking.create', ['service' => 'school-eye-screening']), false)
            ->assertSee('M4.26 10.147', false);
    }

    public function test_it_states_that_screening_is_not_a_diagnosis(): void
    {
        $this->get(route('services'))->assertSee('They are not a diagnosis');
    }
}
