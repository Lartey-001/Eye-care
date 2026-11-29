<?php

namespace Tests\Feature\PublicSite;

use App\Models\ConsentRecord;
use App\Models\GalleryCategory;
use App\Models\GalleryEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_published_photographs_are_shown(): void
    {
        GalleryEntry::factory()->published()->create(['title' => 'Published photograph']);
        GalleryEntry::factory()->create(['title' => 'Draft photograph']);
        GalleryEntry::factory()->published()->create(['title' => 'Removed photograph'])->delete();

        $this->get(route('gallery'))
            ->assertOk()
            ->assertSee('Published photograph')
            ->assertDontSee('Draft photograph')
            ->assertDontSee('Removed photograph');
    }

    public function test_an_empty_gallery_shows_a_friendly_message(): void
    {
        GalleryEntry::factory()->create();

        $this->get(route('gallery'))->assertSee('Photographs coming soon');
    }

    public function test_photographs_can_be_filtered_by_category(): void
    {
        $schools = GalleryCategory::factory()->create(['name' => 'Schools', 'slug' => 'schools']);
        $corporate = GalleryCategory::factory()->create(['name' => 'Corporate', 'slug' => 'corporate']);
        GalleryEntry::factory()->published()->for($schools, 'category')->create(['title' => 'Primary school visit']);
        GalleryEntry::factory()->published()->for($corporate, 'category')->create(['title' => 'Office wellness day']);

        $response = $this->get(route('gallery', ['category' => 'schools']))
            ->assertSee('Primary school visit')
            ->assertDontSee('Office wellness day');

        $this->assertMatchesRegularExpression(
            '#href="'.preg_quote(route('gallery', ['category' => 'schools']), '#').'"\s+aria-current="page"#',
            $response->getContent(),
        );
    }

    public function test_unknown_category_falls_back_to_all_photographs(): void
    {
        GalleryEntry::factory()->published()->create(['title' => 'Any photograph']);

        $this->get(route('gallery', ['category' => 'does-not-exist']))->assertOk()->assertSee('Any photograph');
    }

    public function test_categories_without_published_photographs_are_not_offered(): void
    {
        GalleryCategory::factory()->create(['name' => 'Empty category']);
        GalleryEntry::factory()->for(GalleryCategory::factory()->state(['name' => 'Draft-only category']), 'category')->create();
        GalleryEntry::factory()->published()->for(GalleryCategory::factory()->state(['name' => 'Community']), 'category')->create();

        $this->get(route('gallery'))
            ->assertSee('Community')
            ->assertDontSee('Empty category')
            ->assertDontSee('Draft-only category');
    }

    public function test_event_details_appear_only_when_approved_for_publication(): void
    {
        GalleryEntry::factory()->published()->create([
            'title' => 'Approved details',
            'event_date' => '2026-03-14',
            'event_location' => 'Cape Coast',
            'show_event_details' => true,
        ]);
        GalleryEntry::factory()->published()->create([
            'title' => 'Private details',
            'event_date' => '2026-04-02',
            'event_location' => 'Hidden Town',
            'show_event_details' => false,
        ]);

        $this->get(route('gallery'))
            ->assertSee('March 2026 · Cape Coast')
            ->assertDontSee('Hidden Town')
            ->assertDontSee('April 2026');
    }

    public function test_consent_records_are_never_exposed(): void
    {
        $consent = ConsentRecord::factory()->create(['given_by' => 'Mrs Abena Secret', 'form_reference' => 'CF-PRIVATE-001']);
        GalleryEntry::factory()->published()->for($consent)->create();

        $this->get(route('gallery'))
            ->assertDontSee('Mrs Abena Secret')
            ->assertDontSee('CF-PRIVATE-001');
    }

    public function test_images_are_served_from_the_gallery_disk_with_display_sizes_when_available(): void
    {
        GalleryEntry::factory()->published()->create([
            'image_path' => 'gallery/original.jpg',
            'variants' => ['thumb' => 'gallery/thumb.jpg', 'large' => 'gallery/large.jpg'],
            'caption' => 'Pupils waiting for their screening',
        ]);

        $this->get(route('gallery'))
            ->assertSee('/storage/gallery/thumb.jpg', false)
            ->assertSee('/storage/gallery/large.jpg', false)
            ->assertSee('alt="Pupils waiting for their screening"', false)
            ->assertSee('data-module="lightbox"', false);
    }

    public function test_results_are_paginated(): void
    {
        config(['eyecare.gallery.per_page' => 2]);
        GalleryEntry::factory()->published()->count(3)->sequence(
            ['title' => 'First', 'published_at' => now()],
            ['title' => 'Second', 'published_at' => now()->subDay()],
            ['title' => 'Third', 'published_at' => now()->subDays(2)],
        )->create();

        $this->get(route('gallery'))->assertSee('First')->assertSee('Second')->assertDontSee('>Third<', false);
        $this->get(route('gallery', ['page' => 2]))->assertSee('Third');
    }
}
