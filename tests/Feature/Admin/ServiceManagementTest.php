<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    public function test_services_are_listed_with_their_booking_counts(): void
    {
        $service = Service::factory()->create(['name' => 'School screening']);
        Booking::factory()->count(2)->for($service)->create();
        Service::factory()->create(['name' => 'Retired service', 'is_active' => false]);

        $this->actingAs($this->admin)->get(route('admin.services.index'))
            ->assertOk()
            ->assertSeeInOrder(['School screening', '2 bookings', 'Retired service', 'Inactive']);
    }

    public function test_a_service_can_be_added_with_a_generated_web_address(): void
    {
        $this->actingAs($this->admin)->get(route('admin.services.create'))->assertOk();

        $this->post(route('admin.services.store'), [
            'name' => 'Corporate Eye Health Day',
            'summary' => 'Screening at your workplace.',
            'typical_duration_minutes' => 180,
            'sort_order' => '',
        ])->assertRedirect(route('admin.services.index'));

        $service = Service::sole();
        $this->assertSame('corporate-eye-health-day', $service->slug);
        $this->assertTrue($service->is_active);
        $this->assertSame(0, $service->sort_order);
        $this->assertSame('service.created', AuditLog::sole()->action);

        $this->get(route('services'))->assertSee('Corporate Eye Health Day');
        $this->get(route('booking.create'))->assertSee('Corporate Eye Health Day');
    }

    public function test_web_addresses_must_be_unique(): void
    {
        Service::factory()->create(['slug' => 'school-screening']);

        $this->actingAs($this->admin)
            ->post(route('admin.services.store'), ['name' => 'School Screening'])
            ->assertSessionHasErrors('slug');
    }

    public function test_a_service_can_be_edited_and_the_change_is_audited(): void
    {
        $service = Service::factory()->create(['name' => 'Old name', 'slug' => 'old-name']);

        $this->actingAs($this->admin)->get(route('admin.services.edit', $service))->assertOk()->assertSee('Old name');

        $this->put(route('admin.services.update', $service), ['name' => 'New name', 'slug' => 'old-name', 'sort_order' => 3])
            ->assertRedirect(route('admin.services.index'));

        $service->refresh();
        $this->assertSame('New name', $service->name);
        $this->assertSame('old-name', $service->slug);
        $this->assertSame(3, $service->sort_order);

        $log = AuditLog::sole();
        $this->assertSame('service.updated', $log->action);
        $this->assertSame('Old name', $log->old_values['name']);
    }

    public function test_deactivated_services_are_hidden_from_clients_but_bookings_keep_them(): void
    {
        $service = Service::factory()->create(['name' => 'Seasonal screening']);
        $booking = Booking::factory()->for($service)->create();

        $this->actingAs($this->admin)->patch(route('admin.services.toggle', $service))->assertSessionHas('success');

        $this->assertFalse($service->fresh()->is_active);
        $this->assertSame('service.deactivated', AuditLog::sole()->action);
        $this->get(route('services'))->assertDontSee('Seasonal screening');
        $this->get(route('admin.bookings.show', $booking))->assertSee('Seasonal screening');

        $this->patch(route('admin.services.toggle', $service));
        $this->assertTrue($service->fresh()->is_active);
    }

    public function test_clients_cannot_manage_services(): void
    {
        $service = Service::factory()->create();
        $this->actingAs(User::factory()->client()->create());

        $this->get(route('admin.services.index'))->assertForbidden();
        $this->post(route('admin.services.store'), ['name' => 'Sneaky'])->assertForbidden();
        $this->put(route('admin.services.update', $service), ['name' => 'Sneaky'])->assertForbidden();
        $this->patch(route('admin.services.toggle', $service))->assertForbidden();

        $this->assertSame(1, Service::count());
    }
}
