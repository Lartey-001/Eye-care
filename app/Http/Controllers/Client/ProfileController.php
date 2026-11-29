<?php

namespace App\Http\Controllers\Client;

use App\Enums\OrganisationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\ContactDetailsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The client's profile (§4.3): name and email and password (submitted to Fortify's own endpoints),
 * contact details, and the organisations they represent.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load(['clientProfile', 'organisationContacts.organisation']);

        return view('client.profile', [
            'user' => $user,
            'profile' => $user->clientProfile,
            'organisationContacts' => $user->organisationContacts->filter(fn ($contact) => $contact->organisation !== null),
            'organisationTypes' => OrganisationType::options(),
        ]);
    }

    public function updateContact(ContactDetailsRequest $request): RedirectResponse
    {
        $request->user()->clientProfile()->updateOrCreate([], $request->validated());

        return redirect()->route('client.profile.edit')->with('success', 'Your contact details have been saved.');
    }
}
