<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Client accounts (§4.4 "Clients and organisations"): profile, organisations and full booking history.
 * Accounts are deactivated rather than deleted, so booking history is kept (users.manage).
 */
class ClientController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize(Permission::ManageClients->value);

        $search = trim((string) $request->query('q'));
        $status = $request->query('status');

        $clients = User::role(UserRole::Client->value)
            ->with('clientProfile')
            ->withCount('bookings')
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                $query->where(fn (Builder $query) => $query->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->when($status === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.clients.index', ['clients' => $clients, 'search' => $search, 'status' => $status]);
    }

    public function show(User $client): View
    {
        Gate::authorize(Permission::ManageClients->value);
        abort_unless($client->isClient(), 404);

        $client->load([
            'clientProfile',
            'organisationContacts.organisation',
            'bookings' => fn ($query) => $query->verified()->with('service')->latest('created_at'),
        ]);

        return view('admin.clients.show', ['client' => $client]);
    }

    /**
     * Deactivate or reactivate a client account. A deactivated client is signed out on their next
     * request and cannot sign in; their bookings are unchanged.
     */
    public function toggle(Request $request, User $client, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize(Permission::ManageUsers->value);
        abort_unless($client->isClient(), 404);

        $client->forceFill(['is_active' => ! $client->is_active])->save();

        if (! $client->is_active) {
            // End any active sessions straight away when sessions are stored in the database.
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $client->id)->delete();
            }
            $client->forceFill(['remember_token' => null])->save();
        }

        $audit->record($client->is_active ? 'client.reactivated' : 'client.deactivated', $client,
            ['is_active' => ! $client->is_active], ['is_active' => $client->is_active], "Client account {$client->email}");

        return redirect()->route('admin.clients.show', $client)->with('success', $client->is_active
            ? "{$client->name}'s account has been reactivated."
            : "{$client->name}'s account has been deactivated. They can no longer sign in; their bookings are kept.");
    }
}
