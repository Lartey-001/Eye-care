<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Initial service catalogue: the four services named in §4.2 of the client review document.
 *
 * Development default pending the client's final list and wording (decision D-02).
 * Idempotent: existing services (matched by slug) keep any edits made by administrators.
 */
class ServicesSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'slug' => 'general-eye-screening',
                'name' => 'General eye screening',
                'summary' => 'A quick check of eye health and vision to identify people who may need further care.',
                'typical_duration_minutes' => 120,
            ],
            [
                'slug' => 'vision-screening',
                'name' => 'Vision screening',
                'summary' => 'Visual acuity testing to identify short- or long-sightedness and other vision problems.',
                'typical_duration_minutes' => 120,
            ],
            [
                'slug' => 'comprehensive-screening',
                'name' => 'Comprehensive screening',
                'summary' => 'A more detailed screening covering vision and common eye conditions, with referrals where needed.',
                'typical_duration_minutes' => 240,
            ],
            [
                'slug' => 'eye-health-awareness-programme',
                'name' => 'Eye-health awareness programme',
                'summary' => 'A talk or workshop on protecting eyesight, recognising warning signs and when to seek care.',
                'typical_duration_minutes' => 90,
            ],
        ];

        foreach ($services as $index => $service) {
            Service::withTrashed()->firstOrCreate(
                ['slug' => $service['slug']],
                $service + ['sort_order' => ($index + 1) * 10, 'is_active' => true],
            );
        }
    }
}
