<?php

namespace Tests\Feature\Portal;

use App\Enums\BookingStatus;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ScreeningOutcomeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    public function test_figures_can_be_recorded_for_a_completed_activity(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Completed)->create();

        $this->actingAs($this->admin)->get(route('admin.bookings.show', $booking))->assertSee('Record the figures');

        $this->actingAs($this->admin)->post(route('admin.bookings.outcome', $booking), ['people_screened' => 240, 'referrals_made' => 18, 'notes' => 'Two classes absent.'])
            ->assertRedirect(route('admin.bookings.show', $booking))->assertSessionHas('success');

        $outcome = $booking->screeningOutcome()->sole();
        $this->assertSame(240, $outcome->people_screened);
        $this->assertSame(18, $outcome->referrals_made);
        $this->assertSame($this->admin->id, $outcome->recorded_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'outcome.recorded', 'auditable_id' => $booking->id, 'user_id' => $this->admin->id]);
    }

    public function test_figures_can_be_corrected_and_the_change_is_audited(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Completed)->create();
        $this->actingAs($this->admin)->post(route('admin.bookings.outcome', $booking), ['people_screened' => 240, 'referrals_made' => 18]);

        $this->actingAs($this->admin)->post(route('admin.bookings.outcome', $booking), ['people_screened' => 250, 'referrals_made' => 20]);

        $this->assertSame(1, $booking->screeningOutcome()->count());
        $this->assertSame(250, $booking->screeningOutcome->people_screened);
        $audit = AuditLog::where('action', 'outcome.updated')->sole();
        $this->assertSame(240, $audit->old_values['people_screened']);
        $this->assertSame(250, $audit->new_values['people_screened']);
    }

    public function test_figures_are_validated(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Completed)->create();

        $this->actingAs($this->admin)->from(route('admin.bookings.show', $booking))
            ->post(route('admin.bookings.outcome', $booking), ['people_screened' => 10, 'referrals_made' => 11])
            ->assertSessionHasErrors(['referrals_made' => 'Referrals cannot be more than the number of people screened.']);

        $this->actingAs($this->admin)->from(route('admin.bookings.show', $booking))
            ->post(route('admin.bookings.outcome', $booking), ['people_screened' => -1, 'referrals_made' => 'many'])
            ->assertSessionHasErrors(['people_screened', 'referrals_made']);

        $this->assertDatabaseCount('screening_outcomes', 0);
    }

    public function test_figures_cannot_be_recorded_before_completion(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Scheduled)->create();

        $this->actingAs($this->admin)->from(route('admin.bookings.show', $booking))
            ->post(route('admin.bookings.outcome', $booking), ['people_screened' => 10, 'referrals_made' => 1])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('screening_outcomes', 0);
    }

    public function test_recording_figures_needs_the_permission(): void
    {
        Role::findByName('admin')->revokePermissionTo('outcomes.record');
        $admin = User::factory()->adminWithTwoFactor()->create();
        $booking = Booking::factory()->withStatus(BookingStatus::Completed)->create();

        $this->actingAs($admin)->post(route('admin.bookings.outcome', $booking), ['people_screened' => 10, 'referrals_made' => 1])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.bookings.show', $booking))->assertDontSee('Record the figures');
    }

    public function test_recorded_figures_feed_the_public_impact_section(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Completed)->create();
        $this->actingAs($this->admin)->post(route('admin.bookings.outcome', $booking), ['people_screened' => 1234, 'referrals_made' => 56]);

        auth()->logout();
        $this->get(route('home'))->assertSee('Our work so far')->assertSee('1,234')->assertSee('56');
    }
}
