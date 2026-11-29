<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GalleryEntryRequest;
use App\Jobs\ProcessGalleryImage;
use App\Models\ConsentRecord;
use App\Models\GalleryCategory;
use App\Models\GalleryEntry;
use App\Services\AuditLogger;
use App\Services\GalleryPublisher;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Gallery management (§4.5): review, edit, publish, unpublish and remove photographs, one by one or in bulk.
 */
class GalleryController extends Controller
{
    public function __construct(private GalleryPublisher $publisher) {}

    public function index(Request $request): View
    {
        Gate::authorize(Permission::ManageGallery->value);

        $filters = $request->validate([
            'state' => ['nullable', Rule::in(['draft', 'published', 'processing', 'failed'])],
            'category' => ['nullable', 'integer'],
            'consent' => ['nullable', 'integer'],
        ]);

        $entries = GalleryEntry::query()
            ->with(['category', 'consentRecord'])
            ->when($filters['category'] ?? null, fn (Builder $query, $id) => $query->where('gallery_category_id', $id))
            ->when($filters['consent'] ?? null, fn (Builder $query, $id) => $query->where('consent_record_id', $id))
            ->when($filters['state'] ?? null, function (Builder $query, string $state) {
                match ($state) {
                    'published' => $query->where('is_published', true),
                    'draft' => $query->where('is_published', false)->whereNotNull('processed_at'),
                    'processing' => $query->whereNull('processed_at')->whereNull('processing_error'),
                    'failed' => $query->whereNull('processed_at')->whereNotNull('processing_error'),
                };
            })
            ->latest('id')
            ->paginate(24)
            ->withQueryString();

        return view('admin.gallery.index', [
            'entries' => $entries,
            'filters' => $filters,
            'categories' => GalleryCategory::orderBy('sort_order')->get(),
            'activeConsent' => isset($filters['consent']) ? ConsentRecord::find($filters['consent']) : null,
            'stillProcessing' => $entries->getCollection()->contains(fn (GalleryEntry $entry) => $entry->state() === 'processing'),
        ]);
    }

    public function edit(GalleryEntry $entry): View
    {
        Gate::authorize(Permission::ManageGallery->value);

        return view('admin.gallery.edit', [
            'entry' => $entry->load(['category', 'consentRecord', 'uploader', 'publisher']),
            'categories' => GalleryCategory::orderBy('sort_order')->get(),
            'consentRecords' => ConsentRecord::latest('consent_date')->get(),
        ]);
    }

    public function update(GalleryEntryRequest $request, GalleryEntry $entry, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        $data['show_event_details'] = (bool) ($data['show_event_details'] ?? false);

        $before = $entry->only(array_keys($data));
        $entry->fill(collect($data)->except('consent_record_id')->all());
        $entry->consentRecord()->associate($data['consent_record_id'] ?? null);
        $entry->save();

        $changed = array_diff(array_keys($entry->getChanges()), ['updated_at']);
        if ($changed !== []) {
            $audit->record('gallery.updated', $entry, array_intersect_key($before, array_flip($changed)), $entry->only($changed), "Photograph details updated: {$entry->title}");
        }

        // Changing consent or the children question on a published photograph must still satisfy the rule.
        if ($entry->is_published && ! $entry->fresh('consentRecord')->isReadyToPublish()) {
            $this->publisher->unpublish($entry, $request->user());

            return redirect()->route('admin.gallery.edit', $entry)->with('warning', 'Saved. The photograph was unpublished because its consent is no longer complete.');
        }

        return redirect()->route('admin.gallery.edit', $entry)->with('success', 'Photograph details saved.');
    }

    public function publish(Request $request, GalleryEntry $entry): RedirectResponse
    {
        Gate::authorize(Permission::PublishGallery->value);

        try {
            $this->publisher->publish($entry, $request->user());
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Photograph published. It now appears in the public gallery.');
    }

    public function unpublish(Request $request, GalleryEntry $entry): RedirectResponse
    {
        Gate::authorize(Permission::PublishGallery->value);

        $this->publisher->unpublish($entry, $request->user());

        return back()->with('success', 'Photograph unpublished. It no longer appears in the public gallery.');
    }

    public function destroy(Request $request, GalleryEntry $entry): RedirectResponse
    {
        Gate::authorize(Permission::ManageGallery->value);

        $this->publisher->remove($entry, $request->user());

        return redirect()->route('admin.gallery.index')->with('success', 'Photograph removed.');
    }

    public function retry(GalleryEntry $entry): RedirectResponse
    {
        Gate::authorize(Permission::ManageGallery->value);

        if ($entry->processingFailed() && $entry->source_path) {
            $entry->forceFill(['processing_error' => null])->save();
            ProcessGalleryImage::dispatch($entry);
        }

        return back()->with('success', 'Processing restarted.');
    }

    /**
     * Publish or unpublish several photographs. Each is checked individually; the summary says what happened.
     */
    public function bulk(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::PublishGallery->value);

        $data = $request->validate([
            'action' => ['required', Rule::in(['publish', 'unpublish'])],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*' => ['integer'],
        ], ['entries.required' => 'Tick at least one photograph.']);

        $entries = GalleryEntry::with('consentRecord')->whereKey($data['entries'])->get();
        $done = 0;
        $skipped = [];

        foreach ($entries as $entry) {
            if ($data['action'] === 'unpublish') {
                $this->publisher->unpublish($entry, $request->user());
                $done++;

                continue;
            }

            try {
                $this->publisher->publish($entry, $request->user());
                $done++;
            } catch (DomainException) {
                $skipped[] = $entry->title;
            }
        }

        $verb = $data['action'] === 'publish' ? 'published' : 'unpublished';
        $message = "{$done} ".Str::plural('photograph', $done)." {$verb}.";

        if ($skipped !== []) {
            return back()->with('warning', $message.' Not published (still processing or consent incomplete): '.implode(', ', $skipped).'.');
        }

        return back()->with('success', $message);
    }
}
