<?php

namespace Tests\Feature\Gallery;

use App\Models\AuditLog;
use App\Models\ConsentRecord;
use App\Models\GalleryEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryManagementTest extends TestCase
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

    public function test_the_gallery_list_shows_every_state_and_can_be_filtered(): void
    {
        GalleryEntry::factory()->create(['title' => 'Draft photo']);
        GalleryEntry::factory()->published()->create(['title' => 'Live photo']);
        GalleryEntry::factory()->processing()->create(['title' => 'Busy photo']);
        GalleryEntry::factory()->processing()->create(['title' => 'Broken photo', 'processing_error' => 'Bad file']);

        $this->actingAs($this->admin)->get(route('admin.gallery.index'))
            ->assertOk()
            ->assertSeeInOrder(['Broken photo', 'Processing failed'])
            ->assertSee(['Draft photo', 'Live photo', 'Busy photo'])
            ->assertSee('data-module="auto-refresh"', false);

        $this->get(route('admin.gallery.index', ['state' => 'published']))
            ->assertSee('Live photo')
            ->assertDontSee('Draft photo')
            ->assertDontSee('data-module="auto-refresh"', false);

        $this->get(route('admin.gallery.index', ['state' => 'failed']))->assertSee('Broken photo')->assertDontSee('Busy photo');
    }

    public function test_the_list_can_show_the_photographs_of_one_consent_record(): void
    {
        $consent = ConsentRecord::factory()->create(['label' => 'Harbour school day']);
        GalleryEntry::factory()->for($consent)->create(['title' => 'Harbour photo']);
        GalleryEntry::factory()->create(['title' => 'Other photo']);

        $this->actingAs($this->admin)->get(route('admin.gallery.index', ['consent' => $consent->id]))
            ->assertSee('Harbour school day')
            ->assertSee('Harbour photo')
            ->assertDontSee('Other photo');
    }

    public function test_a_ready_photograph_can_be_published_and_appears_on_the_website(): void
    {
        $entry = GalleryEntry::factory()->create(['title' => 'Ready photo']);

        $this->actingAs($this->admin)->get(route('admin.gallery.edit', $entry))->assertOk()->assertSee('Publish');
        $this->post(route('admin.gallery.publish', $entry))->assertSessionHas('success');

        $entry->refresh();
        $this->assertTrue($entry->is_published);
        $this->assertNotNull($entry->published_at);
        $this->assertSame($this->admin->id, $entry->published_by);
        $this->assertSame('gallery.published', AuditLog::sole()->action);

        $this->get(route('gallery'))->assertSee('Ready photo');
    }

    public function test_publishing_is_refused_without_complete_consent(): void
    {
        $noConsent = GalleryEntry::factory()->withoutConsent()->create();
        $incomplete = GalleryEntry::factory()->for(ConsentRecord::factory()->incomplete())->create();
        $notObtained = GalleryEntry::factory()->for(ConsentRecord::factory()->notObtained())->create();
        $this->actingAs($this->admin);

        foreach ([$noConsent, $incomplete, $notObtained] as $entry) {
            $this->post(route('admin.gallery.publish', $entry))
                ->assertSessionHas('error', 'This photograph cannot be published until its consent record is complete (consent obtained, given by, date and form reference).');
            $this->assertFalse($entry->fresh()->is_published);
        }

        $this->assertSame(0, AuditLog::count());
    }

    public function test_publishing_is_refused_while_processing_or_before_the_children_question_is_answered(): void
    {
        $processing = GalleryEntry::factory()->processing()->create();
        $unanswered = GalleryEntry::factory()->create(['minors_pictured' => null]);
        $this->actingAs($this->admin);

        $this->post(route('admin.gallery.publish', $processing))->assertSessionHas('error', 'This photograph is still being processed. Try again in a moment.');
        $this->post(route('admin.gallery.publish', $unanswered))->assertSessionHas('error', 'Record whether children are pictured before publishing.');

        $this->assertSame(0, GalleryEntry::where('is_published', true)->count());
    }

    public function test_a_photograph_can_be_unpublished(): void
    {
        $entry = GalleryEntry::factory()->published()->create(['title' => 'Was live']);

        $this->actingAs($this->admin)->post(route('admin.gallery.unpublish', $entry))->assertSessionHas('success');

        $this->assertSame('draft', $entry->fresh()->state());
        $this->assertSame('gallery.unpublished', AuditLog::sole()->action);
        $this->get(route('gallery'))->assertDontSee('Was live');
    }

    public function test_bulk_publishing_publishes_ready_photographs_and_names_the_rest(): void
    {
        $ready = GalleryEntry::factory()->count(2)->create();
        $blocked = GalleryEntry::factory()->withoutConsent()->create(['title' => 'Needs consent']);

        $this->actingAs($this->admin)
            ->post(route('admin.gallery.bulk'), ['action' => 'publish', 'entries' => [...$ready->modelKeys(), $blocked->id]])
            ->assertSessionHas('warning', '2 photographs published. Not published (still processing or consent incomplete): Needs consent.');

        $this->assertSame(2, GalleryEntry::where('is_published', true)->count());
        $this->assertFalse($blocked->fresh()->is_published);
    }

    public function test_bulk_unpublishing_and_validation(): void
    {
        $entries = GalleryEntry::factory()->published()->count(3)->create();
        $this->actingAs($this->admin);

        $this->post(route('admin.gallery.bulk'), ['action' => 'unpublish', 'entries' => $entries->modelKeys()])
            ->assertSessionHas('success', '3 photographs unpublished.');
        $this->assertSame(0, GalleryEntry::where('is_published', true)->count());

        $this->post(route('admin.gallery.bulk'), ['action' => 'publish'])->assertSessionHasErrors(['entries' => 'Tick at least one photograph.']);
        $this->post(route('admin.gallery.bulk'), ['action' => 'delete', 'entries' => $entries->modelKeys()])->assertSessionHasErrors('action');
    }

    public function test_details_can_be_edited_and_changes_are_audited(): void
    {
        $entry = GalleryEntry::factory()->create(['title' => 'Old title', 'minors_pictured' => false]);

        $this->actingAs($this->admin)->put(route('admin.gallery.update', $entry), [
            'title' => 'New title',
            'caption' => 'Screening in progress.',
            'consent_record_id' => $entry->consent_record_id,
            'minors_pictured' => '1',
            'show_event_details' => '1',
        ])->assertRedirect(route('admin.gallery.edit', $entry))->assertSessionHas('success');

        $entry->refresh();
        $this->assertSame('New title', $entry->title);
        $this->assertTrue($entry->minors_pictured);
        $this->assertTrue($entry->show_event_details);

        $log = AuditLog::sole();
        $this->assertSame('gallery.updated', $log->action);
        $this->assertSame('Old title', $log->old_values['title']);
        $this->assertSame('New title', $log->new_values['title']);
    }

    public function test_moving_a_published_photograph_to_incomplete_consent_unpublishes_it(): void
    {
        $entry = GalleryEntry::factory()->published()->create();
        $incomplete = ConsentRecord::factory()->incomplete()->create();

        $this->actingAs($this->admin)->put(route('admin.gallery.update', $entry), [
            'title' => $entry->title,
            'consent_record_id' => $incomplete->id,
            'minors_pictured' => '0',
        ])->assertSessionHas('warning');

        $this->assertFalse($entry->fresh()->is_published);
        $this->assertContains('gallery.unpublished', AuditLog::pluck('action')->all());
    }

    public function test_removing_a_photograph_deletes_its_files_and_keeps_an_audit_record(): void
    {
        $entry = GalleryEntry::factory()->published()->create([
            'image_path' => 'gallery/abc/large.webp',
            'variants' => ['large' => 'gallery/abc/large.webp', 'thumb' => 'gallery/abc/thumb.webp'],
        ]);
        Storage::disk('public')->put('gallery/abc/large.webp', 'x');
        Storage::disk('public')->put('gallery/abc/thumb.webp', 'x');
        Storage::disk('public')->put('gallery/other/large.webp', 'x');

        $this->actingAs($this->admin)->delete(route('admin.gallery.destroy', $entry))->assertRedirect(route('admin.gallery.index'));

        Storage::disk('public')->assertMissing('gallery/abc/large.webp');
        Storage::disk('public')->assertMissing('gallery/abc/thumb.webp');
        Storage::disk('public')->assertExists('gallery/other/large.webp');
        $this->assertSoftDeleted($entry);
        $this->assertFalse(GalleryEntry::withTrashed()->find($entry->id)->is_published);
        $this->assertSame('gallery.deleted', AuditLog::sole()->action);
    }

    public function test_removing_an_unprocessed_photograph_deletes_the_private_original(): void
    {
        $entry = GalleryEntry::factory()->processing()->create();
        Storage::disk('local')->put($entry->source_path, 'original');

        $this->actingAs($this->admin)->delete(route('admin.gallery.destroy', $entry));

        Storage::disk('local')->assertMissing($entry->source_path);
    }

    public function test_the_public_gallery_never_shows_unprocessed_photographs(): void
    {
        GalleryEntry::factory()->processing()->published()->create(['title' => 'Half ready']);

        $this->get(route('gallery'))->assertDontSee('Half ready');
    }

    public function test_clients_and_guests_cannot_manage_the_gallery(): void
    {
        $entry = GalleryEntry::factory()->create();
        $client = User::factory()->client()->create();

        $this->get(route('admin.gallery.index'))->assertRedirect(route('login'));

        $this->actingAs($client);
        $this->get(route('admin.gallery.index'))->assertForbidden();
        $this->get(route('admin.gallery.edit', $entry))->assertForbidden();
        $this->post(route('admin.gallery.publish', $entry))->assertForbidden();
        $this->post(route('admin.gallery.bulk'), ['action' => 'publish', 'entries' => [$entry->id]])->assertForbidden();
        $this->put(route('admin.gallery.update', $entry), ['title' => 'Hacked', 'minors_pictured' => '0'])->assertForbidden();
        $this->delete(route('admin.gallery.destroy', $entry))->assertForbidden();

        $this->assertFalse($entry->fresh()->is_published);
        $this->assertNotSame('Hacked', $entry->fresh()->title);
    }
}
