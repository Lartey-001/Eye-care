<?php

namespace Tests\Feature\Gallery;

use App\Jobs\ProcessGalleryImage;
use App\Models\AuditLog;
use App\Models\ConsentRecord;
use App\Models\GalleryCategory;
use App\Models\GalleryEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function newConsentPayload(array $overrides = [], int $photos = 1): array
    {
        return array_merge([
            'consent_mode' => 'new',
            'consent_label' => "St Mary's Primary screening",
            'consent_obtained' => '1',
            'consent_given_by' => 'Mrs Mensah (Head teacher)',
            'consent_date' => today()->toDateString(),
            'consent_form_reference' => 'CF-2026-001',
            'minors_pictured' => '1',
            'photos' => $this->photos($photos),
        ], $overrides);
    }

    /**
     * @return list<UploadedFile>
     */
    private function photos(int $count): array
    {
        return array_map(fn (int $i) => UploadedFile::fake()->image("photo-{$i}.jpg", 800, 600), range(1, $count));
    }

    public function test_upload_page_offers_only_complete_consent_records(): void
    {
        ConsentRecord::factory()->create(['label' => 'Complete school consent']);
        ConsentRecord::factory()->incomplete()->create(['label' => 'Unfinished consent']);

        $this->actingAs($this->admin)
            ->get(route('admin.gallery.upload'))
            ->assertOk()
            ->assertSee('Complete school consent')
            ->assertDontSee('Unfinished consent')
            ->assertSee('name="publish_now"', false);
    }

    public function test_publish_straight_away_is_unticked_by_default(): void
    {
        $html = $this->actingAs($this->admin)->get(route('admin.gallery.upload'))->getContent();

        $this->assertMatchesRegularExpression('/<input[^>]*name="publish_now"[^>]*>/', $html);
        preg_match('/<input[^>]*name="publish_now"[^>]*>/', $html, $match);
        $this->assertStringNotContainsString('checked', $match[0]);
    }

    public function test_a_batch_with_new_consent_records_the_consent_once_and_queues_every_photograph(): void
    {
        Queue::fake();
        $category = GalleryCategory::factory()->create();

        $response = $this->actingAs($this->admin)->post(route('admin.gallery.upload.store'), $this->newConsentPayload([
            'gallery_category_id' => $category->id,
            'caption' => 'Children having their eyes checked.',
            'event_location' => 'Accra',
        ], photos: 3));

        $consent = ConsentRecord::sole();
        $response->assertRedirect(route('admin.gallery.index', ['consent' => $consent->id]))->assertSessionHas('success');

        $this->assertSame("St Mary's Primary screening", $consent->label);
        $this->assertTrue($consent->isComplete());
        $this->assertSame($this->admin->id, $consent->recorded_by);
        $this->assertNull($consent->form_file_path);

        $entries = GalleryEntry::with('consentRecord')->orderBy('id')->get();
        $this->assertCount(3, $entries);
        $this->assertSame(["St Mary's Primary screening – 1", "St Mary's Primary screening – 2", "St Mary's Primary screening – 3"], $entries->pluck('title')->all());

        foreach ($entries as $entry) {
            $this->assertTrue($entry->consentRecord->is($consent));
            $this->assertSame($category->id, $entry->gallery_category_id);
            $this->assertTrue($entry->minors_pictured);
            $this->assertFalse($entry->is_published);
            $this->assertFalse($entry->publish_when_processed);
            $this->assertSame('processing', $entry->state());
            $this->assertSame($this->admin->id, $entry->uploaded_by);
            Storage::disk('local')->assertExists($entry->source_path);
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
        Queue::assertPushed(ProcessGalleryImage::class, 3);
        $this->assertSame(['consent.recorded', 'gallery.uploaded'], AuditLog::orderBy('id')->pluck('action')->all());
    }

    public function test_the_signed_form_scan_is_optional_and_stored_privately(): void
    {
        Queue::fake();

        $this->actingAs($this->admin)->post(route('admin.gallery.upload.store'), $this->newConsentPayload([
            'consent_form_file' => UploadedFile::fake()->create('signed-form.pdf', 120, 'application/pdf'),
        ]))->assertSessionHasNoErrors();

        $consent = ConsentRecord::sole();
        $this->assertStringStartsWith('consent-forms/', $consent->form_file_path);
        Storage::disk('local')->assertExists($consent->form_file_path);
        Storage::disk('public')->assertMissing($consent->form_file_path);
    }

    public function test_a_single_photograph_uses_the_given_title_without_a_number(): void
    {
        Queue::fake();

        $this->actingAs($this->admin)->post(route('admin.gallery.upload.store'), $this->newConsentPayload(['title' => 'Vision check day']));

        $this->assertSame('Vision check day', GalleryEntry::sole()->title);
    }

    public function test_an_existing_complete_consent_record_can_be_reused(): void
    {
        Queue::fake();
        $consent = ConsentRecord::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.gallery.upload.store'), [
            'consent_mode' => 'existing',
            'consent_record_id' => $consent->id,
            'minors_pictured' => '0',
            'photos' => $this->photos(2),
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, ConsentRecord::count());
        $this->assertSame(2, $consent->galleryEntries()->count());
        $this->assertFalse(GalleryEntry::first()->minors_pictured);
    }

    public function test_an_incomplete_consent_record_cannot_be_used(): void
    {
        $consent = ConsentRecord::factory()->incomplete()->create();

        $this->actingAs($this->admin)->post(route('admin.gallery.upload.store'), [
            'consent_mode' => 'existing',
            'consent_record_id' => $consent->id,
            'minors_pictured' => '0',
            'photos' => $this->photos(1),
        ])->assertSessionHasErrors('consent_record_id');

        $this->assertSame(0, GalleryEntry::count());
    }

    public function test_new_consent_must_be_confirmed_and_fully_described(): void
    {
        $this->actingAs($this->admin)->post(route('admin.gallery.upload.store'), $this->newConsentPayload([
            'consent_obtained' => null,
            'consent_given_by' => '',
            'consent_date' => now()->addDay()->toDateString(),
            'consent_form_reference' => '',
        ]))->assertSessionHasErrors(['consent_obtained', 'consent_given_by', 'consent_date', 'consent_form_reference']);

        $this->assertSame(0, ConsentRecord::count());
        $this->assertSame(0, GalleryEntry::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_the_children_question_must_be_answered(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.gallery.upload.store'), $this->newConsentPayload(['minors_pictured' => null]))
            ->assertSessionHasErrors(['minors_pictured' => 'Say whether children are pictured.']);
    }

    public function test_photographs_are_validated(): void
    {
        config(['eyecare.gallery.max_upload_kb' => 1024, 'eyecare.gallery.max_batch' => 2]);
        $this->actingAs($this->admin);

        $this->post(route('admin.gallery.upload.store'), $this->newConsentPayload(['photos' => []]))
            ->assertSessionHasErrors('photos');

        $this->post(route('admin.gallery.upload.store'), $this->newConsentPayload([], photos: 3))
            ->assertSessionHasErrors('photos');

        $this->post(route('admin.gallery.upload.store'), $this->newConsentPayload(['photos' => [UploadedFile::fake()->create('notes.pdf', 50, 'application/pdf')]]))
            ->assertSessionHasErrors('photos.0');

        $this->post(route('admin.gallery.upload.store'), $this->newConsentPayload(['photos' => [UploadedFile::fake()->image('tiny.jpg', 200, 150)]]))
            ->assertSessionHasErrors(['photos.0' => 'Each photograph must be at least 300 × 200 pixels.']);

        $this->post(route('admin.gallery.upload.store'), $this->newConsentPayload(['photos' => [UploadedFile::fake()->image('huge.jpg', 800, 600)->size(2048)]]))
            ->assertSessionHasErrors(['photos.0' => 'Each photograph must be 1 MB or smaller.']);

        $this->assertSame(0, GalleryEntry::count());
    }

    public function test_photographs_are_processed_in_the_background_and_stay_drafts_by_default(): void
    {
        $this->actingAs($this->admin)->post(route('admin.gallery.upload.store'), $this->newConsentPayload([], photos: 2));

        foreach (GalleryEntry::all() as $entry) {
            $this->assertSame('draft', $entry->state());
            $this->assertNull($entry->source_path);
            Storage::disk('public')->assertExists($entry->variants['large']);
            Storage::disk('public')->assertExists($entry->variants['thumb']);
        }

        $this->assertSame([], Storage::disk('local')->files('gallery-uploads'));
    }

    public function test_publish_straight_away_publishes_each_photograph_once_processed(): void
    {
        $this->actingAs($this->admin)->post(route('admin.gallery.upload.store'), $this->newConsentPayload(['publish_now' => '1'], photos: 2));

        foreach (GalleryEntry::all() as $entry) {
            $this->assertSame('published', $entry->state());
            $this->assertSame($this->admin->id, $entry->published_by);
            $this->assertFalse($entry->publish_when_processed);
        }

        $this->assertSame(2, AuditLog::where('action', 'gallery.published')->count());
        $this->get(route('gallery'))->assertSee("St Mary's Primary screening – 2");
    }

    public function test_only_gallery_managers_can_upload(): void
    {
        $this->get(route('admin.gallery.upload'))->assertRedirect(route('login'));

        $client = User::factory()->client()->create();
        $this->actingAs($client)->get(route('admin.gallery.upload'))->assertForbidden();
        $this->actingAs($client)->post(route('admin.gallery.upload.store'), $this->newConsentPayload())->assertForbidden();

        $this->assertSame(0, GalleryEntry::count());
    }
}
