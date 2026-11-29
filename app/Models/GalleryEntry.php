<?php

namespace App\Models;

use Database\Factories\GalleryEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * A gallery photograph. Publication fields are not mass assignable: publishing goes through
 * the gallery service, which checks the consent record on the server (§4.5, §7).
 */
#[Fillable(['gallery_category_id', 'title', 'caption', 'event_date', 'event_location', 'show_event_details', 'minors_pictured'])]
class GalleryEntry extends Model
{
    /** @use HasFactory<GalleryEntryFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'show_event_details' => 'boolean',
            'minors_pictured' => 'boolean',
            'variants' => 'array',
            'processed_at' => 'datetime',
            'publish_when_processed' => 'boolean',
            'width' => 'integer',
            'height' => 'integer',
            'file_size' => 'integer',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<GalleryCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(GalleryCategory::class, 'gallery_category_id');
    }

    /**
     * @return BelongsTo<ConsentRecord, $this>
     */
    public function consentRecord(): BelongsTo
    {
        return $this->belongsTo(ConsentRecord::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * Only entries an administrator has published appear on the public website.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true)->whereNotNull('published_at')->whereNotNull('processed_at');
    }

    /**
     * Display images have been generated and the uploaded original (with its metadata) removed.
     */
    public function isProcessed(): bool
    {
        return $this->processed_at !== null && $this->image_path !== null;
    }

    public function processingFailed(): bool
    {
        return ! $this->isProcessed() && $this->processing_error !== null;
    }

    /**
     * Short publication state for the admin screens: processing, failed, draft or published.
     */
    public function state(): string
    {
        return match (true) {
            $this->processingFailed() => 'failed',
            ! $this->isProcessed() => 'processing',
            $this->is_published => 'published',
            default => 'draft',
        };
    }

    /**
     * Public URL of the image at a given display size ("thumb", "large", …).
     * Falls back to the stored original when that size has not been generated.
     */
    public function imageUrl(string $size = 'large'): string
    {
        $path = $this->variants[$size] ?? $this->image_path;

        return Storage::disk(config('eyecare.gallery.disk'))->url($path);
    }

    /**
     * Text alternative for screen readers: the caption when present, otherwise the title.
     */
    public function altText(): string
    {
        return filled($this->caption) ? $this->caption : $this->title;
    }

    /**
     * Event date/location line, only when the administrator chose to publish it (§4.5).
     */
    public function publicEventDetails(): ?string
    {
        if (! $this->show_event_details) {
            return null;
        }

        $parts = array_filter([
            $this->event_date?->format('F Y'),
            $this->event_location,
        ]);

        return $parts === [] ? null : implode(' · ', $parts);
    }

    /**
     * Consent and the minors question are fully recorded, so the entry may be published.
     */
    public function isReadyToPublish(): bool
    {
        return $this->isProcessed()
            && $this->minors_pictured !== null
            && $this->consentRecord !== null
            && $this->consentRecord->isComplete();
    }
}
