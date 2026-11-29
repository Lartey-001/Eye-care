<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrganisationType;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrganisationRequest;
use App\Models\Booking;
use App\Models\Organisation;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Organisations (§4.4 "Clients and organisations"): details, contacts and booking history.
 */
class OrganisationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize(Permission::ManageOrganisations->value);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(OrganisationType::class)],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));

        $organisations = Organisation::query()
            ->with('primaryContact')
            ->withCount(['bookings', 'contacts'])
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                $query->where(fn (Builder $query) => $query->where('name', 'like', $like)->orWhere('town_city', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.organisations.index', [
            'organisations' => $organisations,
            'search' => $search,
            'activeType' => $filters['type'] ?? null,
            'types' => OrganisationType::options(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize(Permission::ManageOrganisations->value);

        return view('admin.organisations.form', ['organisation' => new Organisation, 'types' => OrganisationType::options()]);
    }

    public function store(OrganisationRequest $request, AuditLogger $audit): RedirectResponse
    {
        $organisation = Organisation::create($request->validated());
        $audit->record('organisation.created', $organisation, [], $request->validated(), "Organisation added: {$organisation->name}");

        return redirect()->route('admin.organisations.show', $organisation)->with('success', "{$organisation->name} has been added. Add a contact person next.");
    }

    public function show(Organisation $organisation): View
    {
        Gate::authorize(Permission::ManageOrganisations->value);

        $organisation->load([
            'contacts' => fn ($query) => $query->with('user')->orderByDesc('is_primary')->orderBy('name'),
            'bookings' => fn ($query) => $query->verified()->with('service')->latest('created_at'),
        ]);

        // Requests made under the same organisation name but not yet linked (guests, or before the organisation existed).
        $possibleMatches = Booking::verified()
            ->whereNull('organisation_id')
            ->where('organisation_name', $organisation->name)
            ->latest('created_at')
            ->limit(20)
            ->get();

        return view('admin.organisations.show', ['organisation' => $organisation, 'possibleMatches' => $possibleMatches]);
    }

    public function edit(Organisation $organisation): View
    {
        Gate::authorize(Permission::ManageOrganisations->value);

        return view('admin.organisations.form', ['organisation' => $organisation, 'types' => OrganisationType::options()]);
    }

    public function update(OrganisationRequest $request, Organisation $organisation, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        $before = $organisation->only(array_keys($data));
        $organisation->update($data);

        $changed = array_diff(array_keys($organisation->getChanges()), ['updated_at']);
        if ($changed !== []) {
            $audit->record('organisation.updated', $organisation, array_intersect_key($before, array_flip($changed)), $organisation->only($changed), "Organisation updated: {$organisation->name}");
        }

        return redirect()->route('admin.organisations.show', $organisation)->with('success', 'Organisation details saved.');
    }
}
