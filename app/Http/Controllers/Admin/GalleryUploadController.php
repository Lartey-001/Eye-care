<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GalleryUploadRequest;
use App\Jobs\ProcessGalleryImage;
use App\Models\ConsentRecord;
use App\Models\GalleryCategory;
use App\Models\GalleryEntry;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Batch upload (§4.5): describe the event and its consent once, add any number of photographs.
 * Originals go to the private disk and are processed in the background (ProcessGalleryImage).
 */
class GalleryUploadController extends Controller
{
    public function create(): View
    {
        Gate::authorize(Permission::ManageGallery->value);

        return view('admin.gallery.upload', [
            'categories' => GalleryCategory::orderBy('sort_order')->orderBy('name')->get(),
            'consentRecords' => ConsentRecord::latest('consent_date')->latest('id')->get()->filter->isComplete()->values(),
            'maxUploadMb' => (int) round(config('eyecare.gallery.max_upload_kb') / 1024),
            'maxBatch' => config('eyecare.gallery.max_batch'),
        ]);
    }

    public function store(GalleryUploadRequest $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        $admin = $request->user();
        $storedFiles = [];

        try {
            $consent = DB::transaction(function () use ($request, $data, $admin, $audit, &$storedFiles): ConsentRecord {
                $consent = $data['consent_mode'] === 'new'
                    ? $this->createConsentRecord($request, $data, $audit, $storedFiles)
                    : ConsentRecord::findOrFail($data['consent_record_id']);

                $baseTitle = filled($data['title'] ?? null) ? $data['title'] : ($consent->label ?: 'Screening activity');
                $photos = $request->file('photos');

                foreach (array_values($photos) as $index => $photo) {
                    $path = $this->storeOriginal($photo);
                    $storedFiles[] = $path;

                    $entry = new GalleryEntry([
                        'gallery_category_id' => $data['gallery_category_id'] ?? null,
                        'title' => count($photos) > 1 ? "{$baseTitle} – ".($index + 1) : $baseTitle,
                        'caption' => $data['caption'] ?? null,
                        'event_date' => $data['event_date'] ?? null,
                        'event_location' => $data['event_location'] ?? null,
                        'show_event_details' => (bool) ($data['show_event_details'] ?? false),
                        'minors_pictured' => (bool) $data['minors_pictured'],
                    ]);
                    $entry->consentRecord()->associate($consent);
                    $entry->forceFill([
                        'source_path' => $path,
                        'mime_type' => $photo->getMimeType() ?? 'application/octet-stream',
                        'file_size' => $photo->getSize(),
                        'uploaded_by' => $admin->getKey(),
                        'publish_when_processed' => (bool) ($data['publish_now'] ?? false),
                    ])->save();

                    ProcessGalleryImage::dispatch($entry);
                }

                $audit->record('gallery.uploaded', $consent, [], ['photos' => count($photos), 'publish_now' => (bool) ($data['publish_now'] ?? false)],
                    count($photos).' photograph(s) uploaded for '.$consent->displayName(), $admin);

                return $consent;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($storedFiles);

            throw $exception;
        }

        $count = count($request->file('photos'));

        return redirect()
            ->route('admin.gallery.index', ['consent' => $consent->id])
            ->with('success', "{$count} ".Str::plural('photograph', $count).' uploaded. They are being prepared and will appear here in a moment'
                .(($data['publish_now'] ?? false) ? ', then be published automatically.' : '. Review them, then publish.'));
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $storedFiles
     */
    private function createConsentRecord(GalleryUploadRequest $request, array $data, AuditLogger $audit, array &$storedFiles): ConsentRecord
    {
        $consent = new ConsentRecord([
            'label' => $data['consent_label'],
            'consent_obtained' => true,
            'given_by' => $data['consent_given_by'],
            'consent_date' => $data['consent_date'],
            'form_reference' => $data['consent_form_reference'],
        ]);

        if ($request->hasFile('consent_form_file')) {
            $file = $request->file('consent_form_file');
            $path = $file->storeAs('consent-forms', Str::uuid().'.'.$file->extension(), 'local');
            $storedFiles[] = $path;
            $consent->forceFill(['form_file_path' => $path]);
        }

        $consent->forceFill(['recorded_by' => $request->user()->getKey()])->save();

        $audit->record('consent.recorded', $consent, [], $consent->only(['label', 'given_by', 'consent_date', 'form_reference']), "Consent recorded: {$consent->label}");

        return $consent;
    }

    private function storeOriginal(UploadedFile $photo): string
    {
        return $photo->storeAs('gallery-uploads', Str::uuid().'.'.$photo->extension(), 'local');
    }
}
