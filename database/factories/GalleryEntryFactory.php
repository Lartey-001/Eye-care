<?php

namespace Database\Factories;

use App\Models\ConsentRecord;
use App\Models\GalleryCategory;
use App\Models\GalleryEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GalleryEntry>
 */
class GalleryEntryFactory extends Factory
{
    /**
     * Default state: an unpublished photograph with complete consent.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gallery_category_id' => GalleryCategory::factory(),
            'consent_record_id' => ConsentRecord::factory(),
            'title' => ucfirst(fake()->words(4, true)),
            'caption' => fake()->sentence(10),
            'event_date' => fake()->dateTimeBetween('-1 year', 'now'),
            'event_location' => fake()->city(),
            'show_event_details' => false,
            'minors_pictured' => false,
            'image_path' => 'gallery/'.fake()->uuid().'.jpg',
            'variants' => null,
            'processed_at' => now(),
            'width' => 1600,
            'height' => 1067,
            'mime_type' => 'image/jpeg',
            'file_size' => fake()->numberBetween(150_000, 900_000),
            'is_published' => false,
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    /**
     * Uploaded but not yet processed (no display image yet).
     */
    public function processing(): static
    {
        return $this->state(fn (array $attributes) => [
            'image_path' => null,
            'source_path' => 'gallery-uploads/'.fake()->uuid().'.jpg',
            'processed_at' => null,
        ]);
    }

    public function withoutConsent(): static
    {
        return $this->state(fn (array $attributes) => ['consent_record_id' => null]);
    }
}
