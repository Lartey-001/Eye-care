<?php

namespace Tests\Feature\Gallery;

use App\Models\AuditLog;
use App\Models\ConsentRecord;
use App\Models\GalleryEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConsentRecordsTest extends TestCase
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
    private function payload(ConsentRecord $record, array $overrides = []): array
    {
        return array_merge([
            'label' => $record->label,
            'consent_obtained' => '1',
            'given_by' => $record->given_by,
            'consent_date' => $record->consent_date->toDateString(),
            'form_reference' => $record->form_reference,
        ], $overrides);
    }

    public function test_consent_records_are_listed_with_their_photograph_counts(): void
    {
        $record = ConsentRecord::factory()->create(['label' => 'Riverside school']);
        GalleryEntry::factory()->for($record)->count(2)->create();
        GalleryEntry::factory()->for($record)->published()->create();
        ConsentRecord::factory()->incomplete()->create(['label' => 'Pending school']);

        $this->actingAs($this->admin)->get(route('admin.consent.index'))
            ->assertOk()
            ->assertSeeInOrder(['Riverside school', 'Complete', '3 photos (1 published)'])
            ->assertSeeInOrder(['Pending school', 'Incomplete']);
    }

    public function test_the_edit_page_shows_the_record(): void
    {
        $record = ConsentRecord::factory()->incomplete()->create(['label' => 'Hilltop school']);

        $this->actingAs($this->admin)->get(route('admin.consent.edit', $record))
            ->assertOk()
            ->assertSee('Hilltop school')
            ->assertSee('This record is incomplete')
            ->assertSee('Delete record');
    }

    public function test_a_record_can_be_updated_and_the_change_is_audited(): void
    {
        $record = ConsentRecord::factory()->create(['form_reference' => 'CF-1']);

        $this->actingAs($this->admin)
            ->put(route('admin.consent.update', $record), $this->payload($record, ['form_reference' => 'CF-2', 'notes' => 'Original in office file.']))
            ->assertRedirect(route('admin.consent.edit', $record))
            ->assertSessionHas('success', 'Consent record saved.');

        $this->assertSame('CF-2', $record->fresh()->form_reference);
        $log = AuditLog::sole();
        $this->assertSame('consent.updated', $log->action);
        $this->assertSame('CF-1', $log->old_values['form_reference']);
    }

    public function test_withdrawing_consent_unpublishes_every_photograph_it_covers(): void
    {
        $record = ConsentRecord::factory()->create();
        GalleryEntry::factory()->for($record)->published()->count(2)->create();
        $otherPhoto = GalleryEntry::factory()->published()->create();

        $this->actingAs($this->admin)
            ->put(route('admin.consent.update', $record), $this->payload($record, ['consent_obtained' => '0']))
            ->assertSessionHas('warning', 'Saved. 2 published photographs were unpublished because the consent is no longer complete.');

        $this->assertFalse($record->fresh()->consent_obtained);
        $this->assertSame(0, $record->galleryEntries()->where('is_published', true)->count());
        $this->assertTrue($otherPhoto->fresh()->is_published);
        $this->assertSame(2, AuditLog::where('action', 'gallery.unpublished')->count());
    }

    public function test_an_unticked_consent_box_stays_unticked_after_a_validation_error(): void
    {
        $record = ConsentRecord::factory()->create();

        $this->actingAs($this->admin)
            ->from(route('admin.consent.edit', $record))
            ->put(route('admin.consent.update', $record), $this->payload($record, ['consent_obtained' => '0', 'label' => '']))
            ->assertSessionHasErrors('label');

        $html = $this->get(route('admin.consent.edit', $record))->getContent();
        preg_match('/<input[^>]*id="consent_obtained"[^>]*>/', $html, $match);
        $this->assertStringNotContainsString('checked', $match[0]);
    }

    public function test_the_signed_form_can_be_replaced_and_is_only_downloadable_by_administrators(): void
    {
        Storage::disk('local')->put('consent-forms/old.pdf', 'old scan');
        $record = ConsentRecord::factory()->create(['form_file_path' => 'consent-forms/old.pdf', 'form_reference' => 'CF-77']);

        $this->actingAs($this->admin)->put(route('admin.consent.update', $record), $this->payload($record, [
            'form_file' => UploadedFile::fake()->createWithContent('scan.pdf', '%PDF-1.4 new scan'),
        ]))->assertSessionHasNoErrors();

        $record->refresh();
        Storage::disk('local')->assertMissing('consent-forms/old.pdf');
        Storage::disk('local')->assertExists($record->form_file_path);

        $this->get(route('admin.consent.download', $record))
            ->assertOk()
            ->assertDownload('cf-77.pdf');

        $this->actingAs(User::factory()->client()->create())
            ->get(route('admin.consent.download', $record))
            ->assertForbidden();
    }

    public function test_downloading_a_missing_form_returns_not_found(): void
    {
        $record = ConsentRecord::factory()->create(['form_file_path' => null]);

        $this->actingAs($this->admin)->get(route('admin.consent.download', $record))->assertNotFound();
    }

    public function test_a_record_covering_photographs_cannot_be_deleted(): void
    {
        $record = ConsentRecord::factory()->create();
        GalleryEntry::factory()->for($record)->create()->delete();

        $this->actingAs($this->admin)
            ->delete(route('admin.consent.destroy', $record))
            ->assertSessionHas('error', 'This consent record covers photographs, so it cannot be deleted.');

        $this->assertModelExists($record);
    }

    public function test_an_unused_record_can_be_deleted_with_its_form(): void
    {
        Storage::disk('local')->put('consent-forms/unused.pdf', 'scan');
        $record = ConsentRecord::factory()->create(['form_file_path' => 'consent-forms/unused.pdf']);

        $this->actingAs($this->admin)->delete(route('admin.consent.destroy', $record))->assertRedirect(route('admin.consent.index'));

        $this->assertModelMissing($record);
        Storage::disk('local')->assertMissing('consent-forms/unused.pdf');
        $this->assertSame('consent.deleted', AuditLog::sole()->action);
    }

    public function test_clients_cannot_see_or_change_consent_records(): void
    {
        $record = ConsentRecord::factory()->create();
        $this->actingAs(User::factory()->client()->create());

        $this->get(route('admin.consent.index'))->assertForbidden();
        $this->get(route('admin.consent.edit', $record))->assertForbidden();
        $this->put(route('admin.consent.update', $record), $this->payload($record, ['consent_obtained' => '0']))->assertForbidden();
        $this->delete(route('admin.consent.destroy', $record))->assertForbidden();

        $this->assertTrue($record->fresh()->consent_obtained);
    }
}
