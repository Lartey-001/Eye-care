<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequest;
use App\Models\Service;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Services offered on the website and in the booking form (§4.4 "Service management").
 * Services are deactivated rather than deleted, so existing bookings keep their service.
 */
class ServiceController extends Controller
{
    public function index(): View
    {
        Gate::authorize(Permission::ManageServices->value);

        return view('admin.services.index', [
            'services' => Service::withCount('bookings')->orderByDesc('is_active')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize(Permission::ManageServices->value);

        return view('admin.services.form', ['service' => new Service(['is_active' => true])]);
    }

    public function store(ServiceRequest $request, AuditLogger $audit): RedirectResponse
    {
        $service = Service::create($request->validated() + ['is_active' => true]);
        $audit->record('service.created', $service, [], $service->only(array_keys($request->validated())), "Service added: {$service->name}");

        return redirect()->route('admin.services.index')->with('success', "{$service->name} has been added and can now be requested.");
    }

    public function edit(Service $service): View
    {
        Gate::authorize(Permission::ManageServices->value);

        return view('admin.services.form', ['service' => $service->loadCount('bookings')]);
    }

    public function update(ServiceRequest $request, Service $service, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        $before = $service->only(array_keys($data));
        $service->update($data);

        $changed = array_diff(array_keys($service->getChanges()), ['updated_at']);
        if ($changed !== []) {
            $audit->record('service.updated', $service, array_intersect_key($before, array_flip($changed)), $service->only($changed), "Service updated: {$service->name}");
        }

        return redirect()->route('admin.services.index')->with('success', "{$service->name} has been updated.");
    }

    /**
     * Deactivate or reactivate. Inactive services disappear from the website and booking form only.
     */
    public function toggle(Service $service, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize(Permission::ManageServices->value);

        $service->forceFill(['is_active' => ! $service->is_active])->save();
        $audit->record($service->is_active ? 'service.reactivated' : 'service.deactivated', $service,
            ['is_active' => ! $service->is_active], ['is_active' => $service->is_active], "Service {$service->name}");

        return redirect()->route('admin.services.index')->with('success', $service->is_active
            ? "{$service->name} is available again."
            : "{$service->name} has been deactivated. It is hidden from the website and booking form; existing bookings are unchanged.");
    }
}
