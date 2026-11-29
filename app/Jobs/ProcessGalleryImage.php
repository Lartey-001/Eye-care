<?php

namespace App\Jobs;

use App\Models\GalleryEntry;
use App\Services\GalleryImageProcessor;
use App\Services\GalleryPublisher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Processes one uploaded photograph in the background (§6.1: images are processed in the background
 * so pages stay fast). Publishes it afterwards if "publish straight away" was ticked at upload.
 */
class ProcessGalleryImage implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(public GalleryEntry $entry)
    {
        $this->afterCommit();
    }

    public function handle(GalleryImageProcessor $processor, GalleryPublisher $publisher): void
    {
        $entry = $this->entry->fresh();

        if ($entry === null || $entry->isProcessed() || $entry->source_path === null) {
            return;
        }

        $processor->process($entry);

        if ($entry->publish_when_processed) {
            $publisher->publishAfterProcessing($entry->fresh(['consentRecord']));
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->entry->fresh()?->forceFill([
            'processing_error' => Str::limit($exception?->getMessage() ?? 'Processing failed.', 250),
        ])->save();
    }
}
