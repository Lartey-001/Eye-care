<?php

namespace App\Services;

use App\Models\GalleryEntry;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Publishing, unpublishing and removing gallery photographs (§4.5).
 *
 * The consent rule is enforced here, on the server: a photograph is published only when it has been
 * processed (metadata removed) and its consent record is complete (consent obtained, given by, date,
 * form reference) and the "children pictured" question is answered. Every change is audited.
 */
class GalleryPublisher
{
    public function __construct(
        private AuditLogger $audit,
        private GalleryImageProcessor $processor,
    ) {}

    /**
     * @throws DomainException with a message safe to show to administrators
     */
    public function publish(GalleryEntry $entry, User $admin): GalleryEntry
    {
        return DB::transaction(function () use ($entry, $admin): GalleryEntry {
            $locked = GalleryEntry::with('consentRecord')->lockForUpdate()->findOrFail($entry->getKey());

            if ($locked->is_published) {
                return $locked;
            }

            $this->assertPublishable($locked);

            $locked->forceFill([
                'is_published' => true,
                'published_at' => now(),
                'published_by' => $admin->getKey(),
                'publish_when_processed' => false,
            ])->save();

            $this->audit->record('gallery.published', $locked, ['is_published' => false], ['is_published' => true], "Photograph published: {$locked->title}", $admin);

            return $locked;
        });
    }

    /**
     * Called by the processing job when "publish straight away" was ticked. Consent was complete at upload,
     * but it is checked again; if anything is missing the photograph simply stays a draft.
     */
    public function publishAfterProcessing(GalleryEntry $entry): void
    {
        $uploader = $entry->uploaded_by ? User::find($entry->uploaded_by) : null;

        if ($uploader === null || ! $entry->isReadyToPublish()) {
            $entry->forceFill(['publish_when_processed' => false])->save();

            return;
        }

        $this->publish($entry, $uploader);
    }

    public function unpublish(GalleryEntry $entry, User $admin): GalleryEntry
    {
        if (! $entry->is_published) {
            return $entry;
        }

        $entry->forceFill(['is_published' => false, 'published_at' => null, 'published_by' => null])->save();

        $this->audit->record('gallery.unpublished', $entry, ['is_published' => true], ['is_published' => false], "Photograph unpublished: {$entry->title}", $admin);

        return $entry;
    }

    /**
     * Remove a photograph: its files are deleted immediately; the record is soft-deleted for the audit trail.
     */
    public function remove(GalleryEntry $entry, User $admin): void
    {
        $this->audit->record('gallery.deleted', $entry, ['title' => $entry->title, 'is_published' => $entry->is_published], [], "Photograph removed: {$entry->title}", $admin);

        $this->processor->deleteFiles($entry);
        $entry->forceFill(['is_published' => false, 'published_at' => null])->save();
        $entry->delete();
    }

    /**
     * @throws DomainException
     */
    public function assertPublishable(GalleryEntry $entry): void
    {
        if (! $entry->isProcessed()) {
            throw new DomainException('This photograph is still being processed. Try again in a moment.');
        }

        if ($entry->consentRecord === null || ! $entry->consentRecord->isComplete()) {
            throw new DomainException('This photograph cannot be published until its consent record is complete (consent obtained, given by, date and form reference).');
        }

        if ($entry->minors_pictured === null) {
            throw new DomainException('Record whether children are pictured before publishing.');
        }
    }
}
