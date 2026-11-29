<?php

namespace Database\Seeders;

use App\Models\GalleryCategory;
use Illuminate\Database\Seeder;

/**
 * Gallery categories suggested in §4.5. Development default pending client confirmation (decision D-09).
 */
class GalleryCategoriesSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'schools' => 'Schools',
            'corporate' => 'Corporate',
            'community' => 'Community',
            'awareness-programmes' => 'Awareness Programmes',
        ];

        $order = 10;

        foreach ($categories as $slug => $name) {
            GalleryCategory::firstOrCreate(['slug' => $slug], ['name' => $name, 'sort_order' => $order]);
            $order += 10;
        }
    }
}
