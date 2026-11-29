<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\OrganisationRequest;
use App\Models\Organisation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Organisations a client represents (§4.3). Creating one makes the client its primary contact;
 * editing is limited to organisations they are a contact for (OrganisationPolicy).
 */
class OrganisationController extends Controller
{
    public function store(OrganisationRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data): void {
            $organisation = Organisation::create(collect($data)->except('position')->all());

            $contact = $organisation->contacts()->make([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->clientProfile?->phone,
                'position' => $data['position'] ?? null,
                'is_primary' => true,
            ]);
            $contact->user()->associate($user);
            $contact->save();
        });

        return redirect()->route('client.profile.edit')->with('success', 'Your organisation has been added.');
    }

    public function update(OrganisationRequest $request, Organisation $organisation): RedirectResponse
    {
        Gate::authorize('update', $organisation);

        $data = $request->validated();

        DB::transaction(function () use ($organisation, $data, $request): void {
            $organisation->update(collect($data)->except('position')->all());
            $organisation->contacts()->where('user_id', $request->user()->id)->update(['position' => $data['position'] ?? null]);
        });

        return redirect()->route('client.profile.edit')->with('success', 'Organisation details saved.');
    }
}
