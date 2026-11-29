<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrganisationContactRequest;
use App\Models\Organisation;
use App\Models\OrganisationContact;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Contact people of an organisation. One contact can be marked as the primary contact.
 * Contacts linked to a client account keep that link; removing a contact never removes the account.
 */
class OrganisationContactController extends Controller
{
    public function store(OrganisationContactRequest $request, Organisation $organisation, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();

        $contact = DB::transaction(function () use ($organisation, $data): OrganisationContact {
            $makePrimary = (bool) ($data['is_primary'] ?? false) || ! $organisation->contacts()->exists();
            if ($makePrimary) {
                $organisation->contacts()->update(['is_primary' => false]);
            }

            return $organisation->contacts()->create(['is_primary' => $makePrimary] + $data);
        });

        $audit->record('organisation.contact_added', $organisation, [], $contact->only(['name', 'email', 'phone', 'position', 'is_primary']), "Contact added to {$organisation->name}: {$contact->name}");

        return redirect()->route('admin.organisations.show', $organisation)->with('success', "{$contact->name} has been added as a contact.");
    }

    public function update(OrganisationContactRequest $request, Organisation $organisation, OrganisationContact $contact, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        $data['is_primary'] = (bool) ($data['is_primary'] ?? false);
        $before = $contact->only(array_keys($data));

        DB::transaction(function () use ($organisation, $contact, $data): void {
            if ($data['is_primary']) {
                $organisation->contacts()->whereKeyNot($contact->id)->update(['is_primary' => false]);
            }
            $contact->update($data);
        });

        $changed = array_diff(array_keys($contact->getChanges()), ['updated_at']);
        if ($changed !== []) {
            $audit->record('organisation.contact_updated', $organisation, array_intersect_key($before, array_flip($changed)), $contact->only($changed), "Contact updated at {$organisation->name}: {$contact->name}");
        }

        return redirect()->route('admin.organisations.show', $organisation)->with('success', "{$contact->name}'s details have been saved.");
    }

    public function destroy(Organisation $organisation, OrganisationContact $contact, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize(Permission::ManageOrganisations->value);

        $audit->record('organisation.contact_removed', $organisation, $contact->only(['name', 'email', 'phone', 'position']), [], "Contact removed from {$organisation->name}: {$contact->name}");
        $contact->delete();

        return redirect()->route('admin.organisations.show', $organisation)->with('success', "{$contact->name} has been removed as a contact.");
    }
}
