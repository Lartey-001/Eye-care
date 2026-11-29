<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConsentRecordRequest;
use App\Models\ConsentRecord;
use App\Services\AuditLogger;
use App\Services\GalleryPublisher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Consent records for gallery photographs (§4.5). Signed forms are stored privately and are only
 * downloadable by administrators with gallery permission.
 */
class ConsentRecordController extends Controller
{
    public function index(): View
    {
        Gate::authorize(Permission::ManageGallery->value);

        return view('admin.consent.index', [
            'records' => ConsentRecord::withCount(['galleryEntries', 'galleryEntries as published_count' => fn ($query) => $query->where('is_published', true)])
                ->latest('consent_date')
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function edit(ConsentRecord $consent): View
    {
        Gate::authorize(Permission::ManageGallery->value);

        return view('admin.consent.edit', ['record' => $consent->loadCount('galleryEntries')]);
    }

    public function update(ConsentRecordRequest $request, ConsentRecord $consent, AuditLogger $audit, GalleryPublisher $publisher): RedirectResponse
    {
        $data = $request->validated();
        $data['consent_obtained'] = (bool) ($data['consent_obtained'] ?? false);
        $before = $consent->only(['label', 'consent_obtained', 'given_by', 'consent_date', 'form_reference', 'notes']);

        $consent->fill(collect($data)->except('form_file')->all());

        if ($request->hasFile('form_file')) {
            $oldPath = $consent->form_file_path;
            $file = $request->file('form_file');
            $consent->forceFill(['form_file_path' => $file->storeAs('consent-forms', Str::uuid().'.'.$file->extension(), 'local')]);
            if ($oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        $consent->save();

        $audit->record('consent.updated', $consent, $before, $consent->only(array_keys($before)), "Consent record updated: {$consent->label}");

        // If the record is no longer complete, photographs relying on it must not stay public.
        $unpublished = 0;
        if (! $consent->isComplete()) {
            foreach ($consent->galleryEntries()->where('is_published', true)->get() as $entry) {
                $publisher->unpublish($entry, $request->user());
                $unpublished++;
            }
        }

        return redirect()->route('admin.consent.edit', $consent)->with(
            $unpublished ? 'warning' : 'success',
            $unpublished ? "Saved. {$unpublished} published ".Str::plural('photograph', $unpublished).' were unpublished because the consent is no longer complete.' : 'Consent record saved.',
        );
    }

    public function download(ConsentRecord $consent): StreamedResponse
    {
        Gate::authorize(Permission::ManageGallery->value);

        abort_unless($consent->form_file_path && Storage::disk('local')->exists($consent->form_file_path), 404);

        $name = Str::slug($consent->form_reference ?: 'consent-form').'.'.pathinfo($consent->form_file_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($consent->form_file_path, $name);
    }

    public function destroy(Request $request, ConsentRecord $consent, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize(Permission::ManageGallery->value);

        if ($consent->galleryEntries()->withTrashed()->exists()) {
            return back()->with('error', 'This consent record covers photographs, so it cannot be deleted.');
        }

        $audit->record('consent.deleted', $consent, $consent->only(['label', 'form_reference']), [], "Consent record deleted: {$consent->label}");

        if ($consent->form_file_path) {
            Storage::disk('local')->delete($consent->form_file_path);
        }
        $consent->delete();

        return redirect()->route('admin.consent.index')->with('success', 'Consent record deleted.');
    }
}
