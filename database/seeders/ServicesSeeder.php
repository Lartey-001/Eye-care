<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Service catalogue: the five "Core Screening Services" supplied by the client, Insight Eye Services (29 Nov 2026).
 * These are the bookable services shown on the website and in the booking form. The "Data and Reporting Services"
 * are information only (config/eyecare.php, data_services).
 *
 * The client's wording is kept. Each description is split into a one-sentence summary (home page cards) and the rest.
 * No durations, prices, equipment or qualifications are added.
 *
 * Idempotent. Existing services (matched by slug) keep administrator edits. Services from earlier draft catalogues are
 * deactivated (never deleted; bookings keep them), but only while they still carry their original draft summary,
 * i.e. an administrator has not edited them.
 */
class ServicesSeeder extends Seeder
{
    /**
     * Earlier draft catalogues: slug => the summaries they were seeded with.
     *
     * @var array<string, list<string>>
     */
    private const RETIRED_DRAFTS = [
        'general-eye-screening' => ['A quick check of eye health and vision to identify people who may need further care.'],
        'comprehensive-screening' => ['A more detailed screening covering vision and common eye conditions, with referrals where needed.'],
        'vision-screening' => [
            'Visual acuity testing to identify short- or long-sightedness and other vision problems.',
            'Basic vision screening programmes to help identify potential vision difficulties and encourage people to seek appropriate professional eye care where necessary.',
        ],
        'eye-health-awareness-programme' => [
            'A talk or workshop on protecting eyesight, recognising warning signs and when to seek care.',
            'Educational sessions and awareness programmes that help individuals understand eye health, healthy vision habits and the importance of regular eye checks.',
        ],
        'school-eye-screening' => ['Organised screening programmes for schools to promote eye health among students and encourage early identification of possible vision problems.'],
        'workplace-eye-screening' => ['Workplace screening programmes for companies and organisations to encourage employees to pay attention to their vision and eye health.'],
        'community-eye-screening' => ['Community-based screening initiatives designed to make basic eye screening more accessible to individuals and communities.'],
        'organisational-eye-care-programmes' => ['Tailored eye-care screening and awareness programmes for institutions, organisations and groups based on their needs.'],
    ];

    public function run(): void
    {
        foreach ($this->catalogue() as $index => $service) {
            Service::withTrashed()->firstOrCreate(
                ['slug' => $service['slug']],
                $service + ['sort_order' => ($index + 1) * 10, 'is_active' => true],
            );
        }

        foreach (self::RETIRED_DRAFTS as $slug => $draftSummaries) {
            Service::query()
                ->where('slug', $slug)
                ->whereIn('summary', $draftSummaries)
                ->where('is_active', true)
                ->update(['is_active' => false]);
        }
    }

    /**
     * @return list<array{slug: string, name: string, summary: string, description: string}>
     */
    public function catalogue(): array
    {
        return [
            [
                'slug' => 'visual-acuity-assessment',
                'name' => 'Visual Acuity Assessment',
                'summary' => 'Evaluates how clearly students can see at different distances using standardised vision charts.',
                'description' => 'It helps identify possible short-sightedness, long-sightedness and other visual difficulties that may affect classroom learning.',
            ],
            [
                'slug' => 'colour-vision-testing',
                'name' => 'Colour Vision Testing',
                'summary' => 'Assesses a student\'s ability to distinguish different colours using recognised colour vision tests.',
                'description' => 'This helps identify possible colour vision deficiencies that may influence activities involving colour recognition and interpretation.',
            ],
            [
                'slug' => 'depth-perception-binocular-vision',
                'name' => 'Depth Perception and Binocular Vision Assessment',
                'summary' => 'Evaluates how effectively both eyes work together to perceive depth, judge distances and maintain coordinated vision.',
                'description' => 'Difficulties in these areas may affect visual comfort, reading and certain learning activities.',
            ],
            [
                'slug' => 'refraction-assessment',
                'name' => 'Refraction Assessment',
                'summary' => 'Determines the eye\'s refractive status and identifies refractive errors such as myopia, hyperopia and astigmatism.',
                'description' => 'The assessment helps establish whether corrective lenses may be required, subject to appropriate clinical evaluation.',
            ],
            [
                'slug' => 'anterior-posterior-eye-examination',
                'name' => 'Anterior and Posterior Eye Examination',
                'summary' => 'Involves examining the front and back structures of the eye to assess ocular health.',
                'description' => 'The anterior examination evaluates structures such as the cornea, conjunctiva and lens, while the posterior examination assesses structures including the retina and optic nerve for possible abnormalities requiring further care.',
            ],
        ];
    }
}
