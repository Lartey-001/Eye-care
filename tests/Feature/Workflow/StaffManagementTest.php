<?php

namespace Tests\Feature\Workflow;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    public function test_the_staff_list_shows_active_staff_first_with_upcoming_work(): void
    {
        $active = StaffProfile::factory()->create(['name' => 'Zara Active']);
        StaffProfile::factory()->inactive()->create(['name' => 'Aaron Inactive']);
        Booking::factory()->scheduledOn(now()->addDays(3)->toDateString())->create()->staff()->attach($active);

        $this->actingAs($this->admin)->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSeeInOrder(['Zara Active', '1 upcoming activity', 'Aaron Inactive', 'Inactive']);
    }

    public function test_staff_can_be_added(): void
    {
        $this->actingAs($this->admin)->post(route('admin.staff.store'), [
            'name' => 'Kojo Asare',
            'email' => 'Kojo.Asare@Clinic.test',
            'phone' => '+233 24 000 1111',
            'job_title' => 'Optometrist',
        ])->assertRedirect(route('admin.staff.index'))->assertSessionHas('success');

        $staff = StaffProfile::sole();
        $this->assertSame('kojo.asare@clinic.test', $staff->email);
        $this->assertTrue($staff->is_active);
        $this->assertNull($staff->user_id);
    }

    public function test_staff_details_are_validated_and_emails_are_unique(): void
    {
        StaffProfile::factory()->create(['email' => 'taken@clinic.test']);

        $this->actingAs($this->admin)->from(route('admin.staff.create'))->post(route('admin.staff.store'), [
            'name' => '',
            'email' => 'TAKEN@clinic.test',
            'phone' => 'phone me',
        ])->assertSessionHasErrors(['name', 'email', 'phone']);

        $this->assertDatabaseCount('staff_profiles', 1);
    }

    public function test_staff_can_be_edited_keeping_their_own_email(): void
    {
        $staff = StaffProfile::factory()->create(['email' => 'esi@clinic.test']);

        $this->actingAs($this->admin)->get(route('admin.staff.edit', $staff))->assertOk()->assertSee('value="esi@clinic.test"', false);

        $this->actingAs($this->admin)->put(route('admin.staff.update', $staff), [
            'name' => 'Esi Mensah', 'email' => 'esi@clinic.test', 'job_title' => 'Ophthalmic Nurse',
        ])->assertRedirect(route('admin.staff.index'));

        $this->assertSame('Ophthalmic Nurse', $staff->fresh()->job_title);
    }

    public function test_staff_can_be_deactivated_and_reactivated_without_losing_assignments(): void
    {
        $staff = StaffProfile::factory()->create();
        $booking = Booking::factory()->withStatus(BookingStatus::Scheduled)->create();
        $booking->staff()->attach($staff);

        $this->actingAs($this->admin)->patch(route('admin.staff.toggle', $staff))->assertSessionHas('success');
        $this->assertFalse($staff->fresh()->is_active);
        $this->assertCount(1, $booking->staff()->get());

        $this->actingAs($this->admin)->patch(route('admin.staff.toggle', $staff));
        $this->assertTrue($staff->fresh()->is_active);
    }

    public function test_inactive_staff_are_not_offered_when_scheduling(): void
    {
        StaffProfile::factory()->create(['name' => 'Available Ama']);
        StaffProfile::factory()->inactive()->create(['name' => 'Departed Dede']);
        $booking = Booking::factory()->withStatus(BookingStatus::Confirmed)->create();

        $this->actingAs($this->admin)->get(route('admin.bookings.show', $booking))
            ->assertSee('Available Ama')
            ->assertDontSee('Departed Dede');
    }

    public function test_clients_cannot_manage_staff(): void
    {
        $client = User::factory()->client()->create();
        $staff = StaffProfile::factory()->create();

        $this->actingAs($client)->get(route('admin.staff.index'))->assertForbidden();
        $this->actingAs($client)->post(route('admin.staff.store'), ['name' => 'X', 'email' => 'x@x.test'])->assertForbidden();
        $this->actingAs($client)->patch(route('admin.staff.toggle', $staff))->assertForbidden();

        $this->assertTrue($staff->fresh()->is_active);
    }
}
