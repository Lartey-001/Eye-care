<?php

namespace Tests\Feature\PublicSite;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\GalleryEntry;
use App\Models\ScreeningOutcome;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_highlights_up_to_six_active_services(): void
    {
        Service::factory()->count(7)->sequence(fn ($sequence) => ['name' => 'Service '.($sequence->index + 1), 'sort_order' => $sequence->index])->create();
        Service::factory()->inactive()->create(['name' => 'Withdrawn service']);

        $this->get(route('home'))
            ->assertSee('Service 1')
            ->assertSee('Service 6')
            ->assertDontSee('Service 7')
            ->assertDontSee('Withdrawn service');
    }

    public function test_without_services_it_invites_a_request_instead_of_a_placeholder(): void
    {
        $this->get(route('home'))
            ->assertSee('Tell us what your group needs')
            ->assertDontSee('listed here soon')
            ->assertSee(route('booking.create'), false);
    }

    public function test_gallery_preview_shows_only_published_photographs(): void
    {
        GalleryEntry::factory()->published()->create(['title' => 'School screening day']);
        GalleryEntry::factory()->create(['title' => 'Unpublished photograph']);

        $this->get(route('home'))
            ->assertSee('Moments from our screening activities')
            ->assertSee('School screening day')
            ->assertDontSee('Unpublished photograph');
    }

    public function test_gallery_preview_is_hidden_when_nothing_is_published(): void
    {
        GalleryEntry::factory()->create();

        $this->get(route('home'))->assertDontSee('Moments from our screening activities');
    }

    public function test_impact_figures_are_hidden_until_activities_are_completed(): void
    {
        Booking::factory()->withStatus(BookingStatus::Scheduled)->create();

        $this->get(route('home'))->assertDontSee('Our work so far');
    }

    public function test_impact_figures_sum_only_completed_activities(): void
    {
        ScreeningOutcome::factory()->create(['people_screened' => 1200, 'referrals_made' => 85]);
        ScreeningOutcome::factory()->create(['people_screened' => 300, 'referrals_made' => 15]);
        ScreeningOutcome::factory()
            ->for(Booking::factory()->withStatus(BookingStatus::Cancelled))
            ->create(['people_screened' => 999, 'referrals_made' => 99]);

        $this->get(route('home'))
            ->assertSee('Our work so far')
            ->assertSeeInOrder(['Screening activities completed', '2', 'People screened', '1,500', 'Referred for further care', '100']);
    }
}
