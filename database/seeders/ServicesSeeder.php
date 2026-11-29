<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Service catalogue: six draft services supplied by the owner on 29 Nov 2026,
 * pending the company's formally confirmed catalogue (decision D-02).
 *
 * Wording rules: screening and awareness only, with no diagnosis, prescriptions, treatment, prices,
 * equipment or qualifications. No typical durations are set until the company confirms them.
 *
 * Idempotent: existing services (matched by slug) keep any edits made by administrators. The one exception is
 * a service still carrying the exact wording of the earlier development catalogue, which is updated to the new text.
 * Services from the earlier catalogue that are no longer listed here are left untouched; deactivate them in
 * Admin → Services if they should no longer be offered.
 */
class ServicesSeeder extends Seeder
{
    /**
     * Summaries from the earlier development catalogue: a service still showing one of these was never edited.
     *
     * @var array<string, string>
     */
    private const PREVIOUS_DEFAULT_SUMMARIES = [
        'vision-screening' => 'Visual acuity testing to identify short- or long-sightedness and other vision problems.',
        'eye-health-awareness-programme' => 'A talk or workshop on protecting eyesight, recognising warning signs and when to seek care.',
    ];

    public function run(): void
    {
        foreach ($this->catalogue() as $index => $service) {
            $attributes = $service + ['sort_order' => ($index + 1) * 10, 'is_active' => true];
            $existing = Service::withTrashed()->where('slug', $service['slug'])->first();

            if ($existing === null) {
                Service::create($attributes);
            } elseif ($existing->summary === (self::PREVIOUS_DEFAULT_SUMMARIES[$service['slug']] ?? null)) {
                $existing->update(['name' => $service['name'], 'summary' => $service['summary'], 'description' => $service['description'], 'typical_duration_minutes' => null, 'sort_order' => $attributes['sort_order']]);
            }
        }
    }

    /**
     * @return list<array{slug: string, name: string, summary: string, description: string}>
     */
    public function catalogue(): array
    {
        return [
            [
                'slug' => 'vision-screening',
                'name' => 'Vision Screening',
                'summary' => 'Basic vision screening programmes to help identify potential vision difficulties and encourage people to seek appropriate professional eye care where necessary.',
                'description' => 'A short, simple check of how well people see, carried out at your chosen venue. Screening is not a diagnosis: anyone who may benefit from a full eye examination is encouraged to visit an eye-care professional.',
            ],
            [
                'slug' => 'school-eye-screening',
                'name' => 'School Eye Screening Programmes',
                'summary' => 'Organised screening programmes for schools to promote eye health among students and encourage early identification of possible vision problems.',
                'description' => 'Planned with the school around its timetable and the number of students, and can be combined with a short eye-health talk for pupils and staff.',
            ],
            [
                'slug' => 'workplace-eye-screening',
                'name' => 'Corporate and Workplace Eye Screening',
                'summary' => 'Workplace screening programmes for companies and organisations to encourage employees to pay attention to their vision and eye health.',
                'description' => 'Arranged at your premises at a time that suits your teams, with practical guidance on looking after eyesight at work.',
            ],
            [
                'slug' => 'community-eye-screening',
                'name' => 'Community Eye Screening',
                'summary' => 'Community-based screening initiatives designed to make basic eye screening more accessible to individuals and communities.',
                'description' => 'Organised with churches, NGOs, community groups and local leaders at a convenient community venue.',
            ],
            [
                'slug' => 'eye-health-awareness-programme',
                'name' => 'Eye Health Education and Awareness',
                'summary' => 'Educational sessions and awareness programmes that help individuals understand eye health, healthy vision habits and the importance of regular eye checks.',
                'description' => 'Talks and workshops for schools, workplaces and community groups, adapted to the audience and the time available.',
            ],
            [
                'slug' => 'organisational-eye-care-programmes',
                'name' => 'Organisational Eye Care Programmes',
                'summary' => 'Tailored eye-care screening and awareness programmes for institutions, organisations and groups based on their needs.',
                'description' => 'We agree the scope, format and schedule with you, and can combine screening with awareness sessions for your members or staff.',
            ],
        ];
    }
}
