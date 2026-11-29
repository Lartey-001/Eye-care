<?php

namespace Tests\Feature\Portal;

use App\Enums\BookingStatus;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\BookingWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->admin = User::factory()->adminWithTwoFactor()->create(['name' => 'Admin Ama']);
    }

    public function test_administrator_status_changes_are_audited_with_who_what_and_where(): void
    {
        $booking = Booking::factory()->create(['reference' => 'EC-2026-0700']);

        $this->actingAs($this->admin)
            ->withServerVariables(['REMOTE_ADDR' => '10.0.0.7'])
            ->post(route('admin.bookings.change', [$booking, 'decline']), ['reason' => 'No capacity.']);

        $log = AuditLog::sole();
        $this->assertSame('booking.status_changed', $log->action);
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertTrue($log->auditable->is($booking));
        $this->assertSame(['status' => 'pending_review'], $log->old_values);
        // MySQL JSON columns may reorder keys, so compare ignoring order.
        $this->assertEquals(['status' => 'declined', 'reason' => 'No capacity.'], $log->new_values);
        $this->assertSame('EC-2026-0700: Pending Review → Declined', $log->description);
        $this->assertSame('10.0.0.7', $log->ip_address);
    }

    public function test_proposals_and_scheduling_are_audited(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Confirmed)->create();
        $staff = StaffProfile::factory()->create();
        $workflow = app(BookingWorkflow::class);
        $this->actingAs($this->admin);

        $workflow->schedule($booking, $this->admin, ['starts_at' => '09:00', 'ends_at' => '11:00', 'venue' => 'Hall'], [$staff->id]);
        $workflow->schedule($booking->fresh(), $this->admin, ['starts_at' => '10:00', 'ends_at' => '12:00', 'venue' => 'Hall'], [$staff->id]);
        $workflow->proposeAlternative($booking->fresh(), $this->admin, ['proposed_date' => now()->addMonth()->toDateString(), 'message' => 'Alt']);

        $actions = AuditLog::orderBy('id')->pluck('action')->all();
        $this->assertSame(['booking.status_changed', 'booking.scheduled', 'booking.schedule_updated', 'booking.status_changed', 'booking.alternative_proposed'], $actions);
        $this->assertSame([$staff->id], AuditLog::where('action', 'booking.scheduled')->sole()->new_values['staff_ids']);
    }

    public function test_requester_actions_are_not_recorded_as_administrator_actions(): void
    {
        $client = User::factory()->client()->create();
        $booking = Booking::factory()->forClient($client)->create();

        $this->actingAs($client)->post(route('client.bookings.cancel', $booking), ['reason' => 'Changed plans.']);

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
    }

    public function test_staff_changes_are_audited(): void
    {
        $this->actingAs($this->admin)->post(route('admin.staff.store'), ['name' => 'Kofi', 'email' => 'kofi@clinic.test']);
        $staff = StaffProfile::sole();
        $this->actingAs($this->admin)->put(route('admin.staff.update', $staff), ['name' => 'Kofi Asante', 'email' => 'kofi@clinic.test']);
        $this->actingAs($this->admin)->patch(route('admin.staff.toggle', $staff));

        $this->assertSame(['staff.created', 'staff.updated', 'staff.deactivated'], AuditLog::orderBy('id')->pluck('action')->all());
        $updated = AuditLog::where('action', 'staff.updated')->sole();
        $this->assertSame(['name' => 'Kofi'], $updated->old_values);
        $this->assertSame(['name' => 'Kofi Asante'], $updated->new_values);
    }

    public function test_saving_unchanged_staff_details_adds_no_entry(): void
    {
        $staff = StaffProfile::factory()->create(['name' => 'Same', 'email' => 'same@clinic.test', 'phone' => null, 'job_title' => null]);

        $this->actingAs($this->admin)->put(route('admin.staff.update', $staff), ['name' => 'Same', 'email' => 'same@clinic.test']);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_audit_page_lists_and_filters_entries(): void
    {
        $other = User::factory()->adminWithTwoFactor()->create(['name' => 'Admin Kojo']);
        Booking::factory()->count(2)->create()->each(fn ($booking) => app(BookingWorkflow::class)->decline($booking, $this->admin, 'Reason one'));
        $this->actingAs($other)->post(route('admin.staff.store'), ['name' => 'Efua', 'email' => 'efua@clinic.test']);

        $this->actingAs($this->admin)->get(route('admin.audit.index'))->assertOk()->assertSee('Pending Review → Declined')->assertSee('Staff member added: Efua');
        $this->actingAs($this->admin)->get(route('admin.audit.index', ['action' => 'staff.created']))->assertSee('Staff member added: Efua')->assertDontSee('Pending Review → Declined');
        $this->actingAs($this->admin)->get(route('admin.audit.index', ['user' => $other->id]))->assertSee('Admin Kojo')->assertDontSee('Pending Review → Declined');
        $this->actingAs($this->admin)->get(route('admin.audit.index', ['from' => now()->addDay()->toDateString()]))->assertSee('No entries');
    }

    public function test_viewing_the_audit_log_needs_the_permission(): void
    {
        $this->actingAs(User::factory()->client()->create())->get(route('admin.audit.index'))->assertForbidden();

        Role::findByName('admin')->revokePermissionTo('audit.view');
        $this->actingAs(User::factory()->adminWithTwoFactor()->create())->get(route('admin.audit.index'))->assertForbidden();
    }

    public function test_audit_entries_never_contain_secrets(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Confirmed)->create();
        $this->actingAs($this->admin)->post(route('admin.bookings.schedule', $booking), [
            'starts_at' => '09:00', 'ends_at' => '10:00', 'venue' => 'Hall', 'staff_ids' => [StaffProfile::factory()->create()->id],
        ]);

        $json = AuditLog::all()->toJson();
        foreach (['password', 'two_factor', 'remember_token', 'verification_token', '_token'] as $secret) {
            $this->assertStringNotContainsString($secret, $json);
        }
    }
}
