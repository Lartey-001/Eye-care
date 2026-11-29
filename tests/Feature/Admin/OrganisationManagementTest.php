<?php

namespace Tests\Feature\Admin;

use App\Enums\OrganisationType;
use App\Enums\RequestType;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Organisation;
use App\Models\OrganisationContact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganisationManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    public function test_organisations_are_listed_searchable_and_filterable(): void
    {
        $school = Organisation::factory()->create(['name' => 'Hope Academy', 'type' => OrganisationType::School, 'town_city' => 'Kumasi']);
        Booking::factory()->forOrganisation($school)->create();
        Organisation::factory()->create(['name' => 'Acme Ltd', 'type' => OrganisationType::Company]);

        $this->actingAs($this->admin)->get(route('admin.organisations.index'))
            ->assertOk()
            ->assertSeeInOrder(['Acme Ltd', 'Hope Academy', '1 booking']);

        $this->get(route('admin.organisations.index', ['q' => 'kumasi']))->assertSee('Hope Academy')->assertDontSee('Acme Ltd');
        $this->get(route('admin.organisations.index', ['type' => 'company']))->assertSee('Acme Ltd')->assertDontSee('Hope Academy');
    }

    public function test_an_organisation_can_be_added_and_edited(): void
    {
        $this->actingAs($this->admin)->get(route('admin.organisations.create'))->assertOk();

        $this->post(route('admin.organisations.store'), ['name' => 'Grace Church', 'type' => 'church', 'town_city' => 'Tema'])
            ->assertSessionHasNoErrors();
        $organisation = Organisation::sole();
        $this->assertSame(OrganisationType::Church, $organisation->type);

        $this->get(route('admin.organisations.edit', $organisation))->assertOk()->assertSee('Grace Church');
        $this->put(route('admin.organisations.update', $organisation), ['name' => 'Grace Chapel', 'type' => 'church', 'phone' => 'call me'])
            ->assertSessionHasErrors('phone');
        $this->put(route('admin.organisations.update', $organisation), ['name' => 'Grace Chapel', 'type' => 'church'])
            ->assertRedirect(route('admin.organisations.show', $organisation));

        $this->assertSame('Grace Chapel', $organisation->fresh()->name);
        $this->assertSame(['organisation.created', 'organisation.updated'], AuditLog::orderBy('id')->pluck('action')->all());
    }

    public function test_the_organisation_page_shows_contacts_history_and_unlinked_requests(): void
    {
        $organisation = Organisation::factory()->create(['name' => 'Hope Academy']);
        $linked = Booking::factory()->forOrganisation($organisation)->create();
        $unlinked = Booking::factory()->group(RequestType::School)->create(['organisation_name' => 'Hope Academy']);
        $other = Booking::factory()->group(RequestType::School)->create(['organisation_name' => 'Other School']);
        $organisation->contacts()->create(['name' => 'Mrs Asante', 'position' => 'Head teacher', 'is_primary' => true]);

        $this->actingAs($this->admin)->get(route('admin.organisations.show', $organisation))
            ->assertOk()
            ->assertSee(['Booking history (1)', $linked->reference, 'Unlinked requests with this name', $unlinked->reference, 'Mrs Asante', 'Primary'])
            ->assertDontSee($other->reference);
    }

    public function test_contacts_can_be_added_edited_and_removed_with_one_primary_contact(): void
    {
        $organisation = Organisation::factory()->create();
        $this->actingAs($this->admin);

        $this->post(route('admin.organisations.contacts.store', $organisation), ['name' => 'First Contact', 'email' => 'First@Example.com'])->assertSessionHasNoErrors();
        $first = OrganisationContact::sole();
        $this->assertTrue($first->is_primary, 'The first contact becomes the primary contact.');
        $this->assertSame('first@example.com', $first->email);

        $this->post(route('admin.organisations.contacts.store', $organisation), ['name' => 'Second Contact', 'phone' => '+233 20 000 0000', 'is_primary' => '1']);
        $second = OrganisationContact::where('name', 'Second Contact')->sole();
        $this->assertTrue($second->is_primary);
        $this->assertFalse($first->fresh()->is_primary);

        $this->put(route('admin.organisations.contacts.update', [$organisation, $first]), ['name' => 'First Contact', 'email' => 'first@example.com', 'position' => 'Bursar', 'is_primary' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue($first->fresh()->is_primary);
        $this->assertSame('Bursar', $first->fresh()->position);
        $this->assertFalse($second->fresh()->is_primary);

        $this->post(route('admin.organisations.contacts.store', $organisation), ['name' => 'No details'])
            ->assertSessionHasErrors(['email' => 'Enter an email address or a phone number.']);

        $this->delete(route('admin.organisations.contacts.destroy', [$organisation, $second]))->assertSessionHas('success');
        $this->assertModelMissing($second);

        $this->assertSame(
            ['organisation.contact_added', 'organisation.contact_added', 'organisation.contact_updated', 'organisation.contact_removed'],
            AuditLog::orderBy('id')->pluck('action')->all(),
        );
    }

    public function test_a_contact_of_another_organisation_cannot_be_changed_through_this_one(): void
    {
        $organisation = Organisation::factory()->create();
        $foreignContact = Organisation::factory()->create()->contacts()->create(['name' => 'Elsewhere', 'email' => 'x@example.com']);

        $this->actingAs($this->admin)->delete(route('admin.organisations.contacts.destroy', [$organisation, $foreignContact]))->assertNotFound();

        $this->assertModelExists($foreignContact);
    }

    public function test_a_booking_can_be_linked_to_and_unlinked_from_an_organisation(): void
    {
        $organisation = Organisation::factory()->create(['name' => 'Hope Academy']);
        $booking = Booking::factory()->group(RequestType::School)->create(['organisation_name' => 'Hope Academy']);

        $this->actingAs($this->admin)->get(route('admin.bookings.show', $booking))->assertSee('Organisation record')->assertSee('Not linked.');

        $this->post(route('admin.bookings.organisation', $booking), ['organisation_id' => $organisation->id])->assertSessionHas('success');
        $this->assertTrue($booking->fresh()->organisation->is($organisation));
        $this->assertSame('Hope Academy', $booking->fresh()->organisation_name);

        $this->post(route('admin.bookings.organisation', $booking), ['organisation_id' => '']);
        $this->assertNull($booking->fresh()->organisation_id);

        $this->assertSame(['booking.organisation_linked', 'booking.organisation_linked'], AuditLog::orderBy('id')->pluck('action')->all());

        $this->post(route('admin.bookings.organisation', $booking), ['organisation_id' => 999999])->assertSessionHasErrors('organisation_id');
    }

    public function test_clients_cannot_manage_organisations(): void
    {
        $organisation = Organisation::factory()->create(['name' => 'Original']);
        $contact = $organisation->contacts()->create(['name' => 'Someone', 'email' => 's@example.com']);
        $booking = Booking::factory()->create();
        $this->actingAs(User::factory()->client()->create());

        $this->get(route('admin.organisations.index'))->assertForbidden();
        $this->get(route('admin.organisations.show', $organisation))->assertForbidden();
        $this->put(route('admin.organisations.update', $organisation), ['name' => 'Changed', 'type' => 'school'])->assertForbidden();
        $this->post(route('admin.organisations.contacts.store', $organisation), ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
        $this->delete(route('admin.organisations.contacts.destroy', [$organisation, $contact]))->assertForbidden();
        $this->post(route('admin.bookings.organisation', $booking), ['organisation_id' => $organisation->id])->assertForbidden();

        $this->assertSame('Original', $organisation->fresh()->name);
        $this->assertNull($booking->fresh()->organisation_id);
    }
}
