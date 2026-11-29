<?php

namespace Tests\Feature\Workflow;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-01 09:00');
        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    public function test_the_calendar_shows_confirmed_and_scheduled_activities_of_the_month(): void
    {
        Booking::factory()->scheduledOn('2026-12-10', '09:30', '12:00')->group()->create(['organisation_name' => 'Mfantsipim School']);
        Booking::factory()->withStatus(BookingStatus::Confirmed)->group()->create(['organisation_name' => 'Ridge Church', 'scheduled_date' => '2026-12-15']);
        Booking::factory()->withStatus(BookingStatus::Cancelled)->group()->create(['organisation_name' => 'Cancelled Co', 'scheduled_date' => '2026-12-12']);
        Booking::factory()->scheduledOn('2027-01-20')->group()->create(['organisation_name' => 'January Group']);
        Booking::factory()->unverified()->scheduledOn('2026-12-11')->group()->create(['organisation_name' => 'Unverified Org']);

        $this->actingAs($this->admin)->get(route('admin.calendar'))
            ->assertOk()
            ->assertSee('December 2026')
            ->assertSee('Mfantsipim School')
            ->assertSee('09:30')
            ->assertSee('Ridge Church')
            ->assertDontSee('Cancelled Co')
            ->assertDontSee('January Group')
            ->assertDontSee('Unverified Org');
    }

    public function test_the_calendar_navigates_between_months_and_ignores_bad_input(): void
    {
        Booking::factory()->scheduledOn('2027-01-20')->group()->create(['organisation_name' => 'January Group']);

        $this->actingAs($this->admin)->get(route('admin.calendar', ['month' => '2027-01']))
            ->assertSee('January 2027')
            ->assertSee('January Group')
            ->assertSee('month=2026-12', false)
            ->assertSee('month=2027-02', false);

        $this->actingAs($this->admin)->get(route('admin.calendar', ['month' => '2027-13']))->assertOk()->assertSee('December 2026');
        $this->actingAs($this->admin)->get(route('admin.calendar', ['month' => 'nonsense']))->assertOk()->assertSee('December 2026');
    }

    public function test_the_dashboard_counts_each_stage_and_lists_the_next_two_weeks(): void
    {
        Booking::factory()->count(2)->create();
        Booking::factory()->withStatus(BookingStatus::AwaitingClientResponse)->create();
        Booking::factory()->withStatus(BookingStatus::Confirmed)->create(['scheduled_date' => '2027-02-01']);
        $soon = Booking::factory()->scheduledOn('2026-12-05', '10:00', '12:00')->group()->create(['organisation_name' => 'Soon School']);
        $soon->staff()->attach(StaffProfile::factory()->create(['name' => 'Nurse Efua']));
        Booking::factory()->scheduledOn('2027-03-01')->group()->create(['organisation_name' => 'Later School']);
        Booking::factory()->count(3)->withStatus(BookingStatus::Completed)->create();

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertSeeInOrder(['Pending review', '2', 'Awaiting client response', '1', 'Confirmed', '1', 'Scheduled', '2', 'Completed screenings', '3', 'All booking requests', '9'])
            ->assertSee('Soon School')
            ->assertSee('Nurse Efua')
            ->assertDontSee('Later School');
    }

    public function test_clients_cannot_open_the_calendar(): void
    {
        $this->actingAs(User::factory()->client()->create())->get(route('admin.calendar'))->assertForbidden();
    }
}
