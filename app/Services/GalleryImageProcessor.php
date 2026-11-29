<?php

namespace App\Services;

use App\Models\GalleryEntry;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

/**
 * Turns an uploaded photograph into the public display images (§4.5, §6.1 "Image processing").
 *
 * - Rotates phone photos the right way up (EXIF orientation), then re-encodes them. Re-encoding with GD
 *   keeps only the pixels, so all hidden metadata (EXIF, GPS location, camera details) is removed.
 * - Creates a "large" (max 2000 px) and a "thumb" (max 640 px) WebP version on the public disk,
 *   in a random, unguessable folder.
 * - Deletes the uploaded original from the private disk.
 */
class GalleryImageProcessor
{
    public const LARGE_MAX = 2000;

    public const THUMB_MAX = 640;

    public function process(GalleryEntry $entry): GalleryEntry
    {
        $privateDisk = Storage::disk('local');
        $publicDisk = Storage::disk(config('eyecare.gallery.disk'));

        $manager = ImageManager::usingDriver(GdDriver::class, autoOrientation: true, strip: true, decodeAnimation: false);
        $image = $manager->decodePath($privateDisk->path($entry->source_path));

        $folder = 'gallery/'.Str::uuid();

        $large = $image->scaleDown(width: self::LARGE_MAX, height: self::LARGE_MAX);
        $width = $large->width();
        $height = $large->height();
        $largeData = $large->encodeUsingFormat(Format::WEBP, quality: 82)->toString();

        $thumbData = $large->scaleDown(width: self::THUMB_MAX, height: self::THUMB_MAX)
            ->encodeUsingFormat(Format::WEBP, quality: 78)
            ->toString();

        $publicDisk->put("{$folder}/large.webp", $largeData);
        $publicDisk->put("{$folder}/thumb.webp", $thumbData);

        $source = $entry->source_path;

        $entry->forceFill([
            'image_path' => "{$folder}/large.webp",
            'variants' => ['large' => "{$folder}/large.webp", 'thumb' => "{$folder}/thumb.webp"],
            'width' => $width,
            'height' => $height,
            'mime_type' => 'image/webp',
            'file_size' => strlen($largeData),
            'processed_at' => now(),
            'processing_error' => null,
            'source_path' => null,
        ])->save();

        $privateDisk->delete($source);

        return $entry;
    }

    /**
     * Remove every stored file of an entry (display images and any unprocessed original).
     */
    public function deleteFiles(GalleryEntry $entry): void
    {
        if ($entry->image_path) {
            Storage::disk(config('eyecare.gallery.disk'))->deleteDirectory(dirname($entry->image_path));
        }

        if ($entry->source_path) {
            Storage::disk('local')->delete($entry->source_path);
        }
    }
}
