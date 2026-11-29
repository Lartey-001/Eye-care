<?php

namespace Tests\Feature\Gallery;

use App\Jobs\ProcessGalleryImage;
use App\Models\ConsentRecord;
use App\Models\GalleryEntry;
use App\Models\User;
use App\Services\GalleryImageProcessor;
use App\Services\GalleryPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class GalleryImageProcessingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    /**
     * A real JPEG carrying an EXIF block with an orientation tag and a GPS location, as phones produce.
     */
    private function jpegWithExif(int $width, int $height, int $orientation = 1): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 30, 120, 200));
        ob_start();
        imagejpeg($image, null, 90);
        $jpeg = ob_get_clean();

        // TIFF header (little endian), IFD0 at offset 8 with Orientation + GPS pointer, GPS IFD at offset 38.
        $entry = fn (int $tag, int $type, int $count, string $value) => pack('vvV', $tag, $type, $count).str_pad($value, 4, "\0");
        $ifd0 = pack('v', 2)
            .$entry(0x0112, 3, 1, pack('v', $orientation))
            .$entry(0x8825, 4, 1, pack('V', 38))
            .pack('V', 0);
        $gps = pack('v', 2)
            .$entry(0x0000, 1, 4, "\x02\x02\x00\x00")
            .$entry(0x0001, 2, 2, "N\0")
            .pack('V', 0);
        $exif = "Exif\0\0".'II'.pack('vV', 42, 8).$ifd0.$gps;
        $app1 = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif;

        return substr($jpeg, 0, 2).$app1.substr($jpeg, 2);
    }

    private function uploadedEntry(string $bytes, array $attributes = []): GalleryEntry
    {
        $path = 'gallery-uploads/'.fake()->uuid().'.jpg';
        Storage::disk('local')->put($path, $bytes);

        return GalleryEntry::factory()->processing()->create(array_merge(['source_path' => $path], $attributes));
    }

    public function test_the_test_photograph_really_carries_location_metadata(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'exif');
        file_put_contents($path, $this->jpegWithExif(400, 300, 6));

        $exif = exif_read_data($path);
        unlink($path);

        $this->assertSame(6, $exif['Orientation']);
        $this->assertSame('N', $exif['GPSLatitudeRef']);
    }

    public function test_processing_removes_metadata_and_turns_phone_photos_the_right_way_up(): void
    {
        $entry = $this->uploadedEntry($this->jpegWithExif(400, 300, orientation: 6));
        $source = $entry->source_path;

        app(GalleryImageProcessor::class)->process($entry);
        $entry->refresh();

        $large = Storage::disk('public')->get($entry->variants['large']);
        $this->assertStringNotContainsString('Exif', $large);
        $this->assertStringNotContainsString('EXIF', $large);

        // Orientation 6 means "rotate 90°": the 400 × 300 original is displayed as 300 × 400.
        [$width, $height] = getimagesizefromstring($large);
        $this->assertSame([300, 400], [$width, $height]);
        $this->assertSame([300, 400], [$entry->width, $entry->height]);

        Storage::disk('local')->assertMissing($source);
        $this->assertNull($entry->source_path);
    }

    public function test_processing_creates_web_sized_large_and_thumbnail_versions(): void
    {
        $entry = $this->uploadedEntry($this->jpegWithExif(2400, 1600));

        app(GalleryImageProcessor::class)->process($entry);
        $entry->refresh();

        $this->assertSame('image/webp', $entry->mime_type);
        $this->assertNotNull($entry->processed_at);
        $this->assertSame('draft', $entry->state());
        $this->assertSame($entry->variants['large'], $entry->image_path);
        $this->assertMatchesRegularExpression('#^gallery/[0-9a-f-]{36}/large\.webp$#', $entry->image_path);

        $large = getimagesizefromstring(Storage::disk('public')->get($entry->variants['large']));
        $thumb = getimagesizefromstring(Storage::disk('public')->get($entry->variants['thumb']));
        $this->assertSame([2000, 1333, 'image/webp'], [$large[0], $large[1], $large['mime']]);
        $this->assertSame([640, 427, 'image/webp'], [$thumb[0], $thumb[1], $thumb['mime']]);
        $this->assertSame(strlen(Storage::disk('public')->get($entry->image_path)), $entry->file_size);
    }

    public function test_small_photographs_are_not_enlarged(): void
    {
        $entry = $this->uploadedEntry($this->jpegWithExif(500, 400));

        app(GalleryImageProcessor::class)->process($entry);

        $this->assertSame([500, 400], [$entry->fresh()->width, $entry->fresh()->height]);
    }

    public function test_the_job_skips_photographs_that_are_already_processed_or_removed(): void
    {
        $processed = GalleryEntry::factory()->create();
        $before = $processed->image_path;

        (new ProcessGalleryImage($processed))->handle(app(GalleryImageProcessor::class), app(GalleryPublisher::class));

        $this->assertSame($before, $processed->fresh()->image_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_failed_job_marks_the_photograph_as_failed_and_it_can_be_retried(): void
    {
        Queue::fake();
        $admin = User::factory()->adminWithTwoFactor()->create();
        $entry = $this->uploadedEntry('not an image');

        (new ProcessGalleryImage($entry))->failed(new RuntimeException('Unsupported image format.'));
        $this->assertSame('failed', $entry->fresh()->state());

        $this->actingAs($admin)
            ->get(route('admin.gallery.edit', $entry))
            ->assertSee('Processing failed: Unsupported image format.')
            ->assertSee('Try processing again');

        $this->actingAs($admin)->post(route('admin.gallery.retry', $entry))->assertSessionHas('success');

        $this->assertSame('processing', $entry->fresh()->state());
        Queue::assertPushed(ProcessGalleryImage::class, fn ($job) => $job->entry->is($entry));
    }

    public function test_automatic_publishing_is_cancelled_when_consent_became_incomplete(): void
    {
        $entry = $this->uploadedEntry($this->jpegWithExif(600, 400), [
            'consent_record_id' => ConsentRecord::factory()->incomplete(),
            'uploaded_by' => User::factory()->adminWithTwoFactor(),
            'publish_when_processed' => true,
        ]);

        ProcessGalleryImage::dispatch($entry);

        $entry->refresh();
        $this->assertSame('draft', $entry->state());
        $this->assertFalse($entry->publish_when_processed);
    }
}
