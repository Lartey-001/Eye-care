<?php

namespace Tests\Feature\Portal;

use App\Enums\OrganisationType;
use App\Models\Organisation;
use App\Models\OrganisationContact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();

        config(['eyecare.email_verification.enabled' => false]);
        $this->client = User::factory()->client()->create(['name' => 'Akua Ofori', 'email' => 'akua@example.com']);
    }

    public function test_the_profile_page_renders(): void
    {
        $this->actingAs($this->client)->get(route('client.profile.edit'))
            ->assertOk()->assertSee('value="Akua Ofori"', false)->assertSee('Change password')->assertSee('Add an organisation');
    }

    public function test_contact_details_are_saved(): void
    {
        $this->actingAs($this->client)->put(route('client.profile.contact'), ['phone' => '+233 24 111 2222', 'town_city' => 'Kumasi', 'region' => 'Ashanti'])
            ->assertRedirect(route('client.profile.edit'));

        $this->assertSame('Kumasi', $this->client->clientProfile()->sole()->town_city);

        $this->actingAs($this->client)->put(route('client.profile.contact'), ['phone' => 'not a phone'])->assertSessionHasErrors('phone');
        $this->assertSame(1, $this->client->clientProfile()->count());
    }

    public function test_name_and_email_can_be_changed_and_the_email_is_stored_in_lowercase(): void
    {
        $this->actingAs($this->client)->from(route('client.profile.edit'))
            ->put(route('user-profile-information.update'), ['name' => 'Akua Mensah', 'email' => 'Akua.Mensah@Example.com'])
            ->assertRedirect(route('client.profile.edit'));

        $this->assertSame('Akua Mensah', $this->client->fresh()->name);
        $this->assertSame('akua.mensah@example.com', $this->client->fresh()->email);
    }

    public function test_the_password_can_be_changed_with_the_current_password(): void
    {
        $this->actingAs($this->client)->from(route('client.profile.edit'))->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'NewPassword2026',
            'password_confirmation' => 'NewPassword2026',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NewPassword2026', $this->client->fresh()->password));

        $this->actingAs($this->client)->from(route('client.profile.edit'))->put(route('user-password.update'), [
            'current_password' => 'wrong',
            'password' => 'Another2026Pass',
            'password_confirmation' => 'Another2026Pass',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');
    }

    public function test_a_client_can_add_an_organisation_and_becomes_its_primary_contact(): void
    {
        $this->actingAs($this->client)->post(route('client.organisations.store'), [
            '_organisation' => 'new',
            'name' => 'Kumasi Girls School',
            'type' => OrganisationType::School->value,
            'position' => 'Head teacher',
            'town_city' => 'Kumasi',
        ])->assertRedirect(route('client.profile.edit'));

        $organisation = Organisation::sole();
        $contact = $organisation->contacts()->sole();
        $this->assertSame(OrganisationType::School, $organisation->type);
        $this->assertSame($this->client->id, $contact->user_id);
        $this->assertTrue($contact->is_primary);
        $this->assertSame('Head teacher', $contact->position);

        $this->actingAs($this->client)->get(route('client.profile.edit'))->assertSee('Kumasi Girls School')->assertSee('School · Head teacher');
    }

    public function test_a_client_can_edit_their_own_organisation_but_not_others(): void
    {
        $own = Organisation::factory()->create(['name' => 'Own Org']);
        OrganisationContact::factory()->for($own)->create(['user_id' => $this->client->id]);
        $foreign = Organisation::factory()->create(['name' => 'Foreign Org']);

        $payload = ['name' => 'Renamed', 'type' => OrganisationType::Company->value];

        $this->actingAs($this->client)->put(route('client.organisations.update', $own), $payload)->assertRedirect(route('client.profile.edit'));
        $this->actingAs($this->client)->put(route('client.organisations.update', $foreign), $payload)->assertForbidden();

        $this->assertSame('Renamed', $own->fresh()->name);
        $this->assertSame('Foreign Org', $foreign->fresh()->name);
    }

    public function test_a_failed_organisation_form_does_not_refill_the_account_form(): void
    {
        $this->actingAs($this->client)->from(route('client.profile.edit'))
            ->post(route('client.organisations.store'), ['_organisation' => 'new', 'name' => 'Half-typed Org', 'type' => ''])
            ->assertSessionHasErrors('type');

        $content = $this->actingAs($this->client)->get(route('client.profile.edit'))->getContent();

        $this->assertStringContainsString('value="Akua Ofori"', $content, 'The account name must keep the real name.');
        $this->assertStringContainsString('value="Half-typed Org"', $content, 'The submitted organisation form keeps its input.');
        $this->assertSame(1, substr_count($content, 'value="Half-typed Org"'));
    }

    public function test_administrators_cannot_use_client_profile_routes(): void
    {
        $admin = User::factory()->adminWithTwoFactor()->create();

        $this->actingAs($admin)->get(route('client.profile.edit'))->assertForbidden();
        $this->actingAs($admin)->post(route('client.organisations.store'), ['name' => 'X', 'type' => 'school'])->assertForbidden();
    }
}
