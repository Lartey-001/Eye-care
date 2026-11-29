<?php

namespace Tests\Feature\Booking;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBookingNotesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    public function test_an_administrator_can_add_and_change_notes_and_the_change_is_audited(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($this->admin)
            ->from(route('admin.bookings.show', $booking))
            ->post(route('admin.bookings.notes', $booking), ['admin_notes' => '  Head teacher prefers mornings.  '])
            ->assertRedirect(route('admin.bookings.show', $booking))
            ->assertSessionHas('success', 'Administrative notes saved.');

        $this->assertSame('Head teacher prefers mornings.', $booking->fresh()->admin_notes);

        $log = AuditLog::query()->where('action', 'booking.admin_notes_updated')->sole();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertStringNotContainsString('Head teacher', json_encode($log->toArray()), 'Note text must not be copied into the permanent audit log.');

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Administrative notes')
            ->assertSee('Head teacher prefers mornings.');
    }

    public function test_notes_can_be_cleared_and_saving_unchanged_notes_is_not_audited(): void
    {
        $booking = Booking::factory()->create(['admin_notes' => null]);
        $booking->forceFill(['admin_notes' => 'Old note'])->save();

        $this->actingAs($this->admin)->post(route('admin.bookings.notes', $booking), ['admin_notes' => 'Old note']);
        $this->assertSame(0, AuditLog::query()->where('action', 'booking.admin_notes_updated')->count());

        $this->actingAs($this->admin)->post(route('admin.bookings.notes', $booking), ['admin_notes' => ''])->assertSessionHasNoErrors();
        $this->assertNull($booking->fresh()->admin_notes);
    }

    public function test_notes_are_limited_in_length(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.bookings.notes', $booking), ['admin_notes' => str_repeat('a', 5001)])
            ->assertSessionHasErrors('admin_notes');

        $this->assertNull($booking->fresh()->admin_notes);
    }

    public function test_clients_and_guests_cannot_save_or_see_notes(): void
    {
        $client = User::factory()->client()->create();
        $booking = Booking::factory()->forClient($client)->create();
        $booking->forceFill(['admin_notes' => 'Internal: check venue access'])->save();

        $this->actingAs($client)->post(route('admin.bookings.notes', $booking), ['admin_notes' => 'Hacked'])->assertForbidden();
        $this->assertSame('Internal: check venue access', $booking->fresh()->admin_notes);

        $this->actingAs($client)->get(route('client.bookings.show', $booking))->assertOk()->assertDontSee('Internal: check venue access');

        auth()->logout();
        $this->post(route('admin.bookings.notes', $booking), ['admin_notes' => 'Hacked'])->assertRedirect(route('login'));
        $this->post(route('tracking.lookup'), ['reference' => $booking->reference, 'email' => $booking->contact_email])
            ->assertOk()
            ->assertDontSee('Internal: check venue access');
    }

    public function test_the_public_booking_form_cannot_set_notes(): void
    {
        $this->assertNotContains('admin_notes', (new Booking)->getFillable());
    }
}
