<?php

namespace Tests\Feature\PublicSite;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_shows_introduction_motto_vision_mission_values_and_objectives_in_order(): void
    {
        $company = config('eyecare.company');
        $about = config('eyecare.about');

        $response = $this->get(route('about'))->assertOk();

        $response->assertSeeInOrder([
            'AcuVista Eye Care Services',
            'Who we are',
            'AcuVista Eye Care Services is a professional, accessible and community-oriented eye-care service provider.',
            'Our motto', 'Clearer Vision, Healthier Lives.',
            'Our vision', $about['vision'],
            'Our mission', $about['mission'],
            'Core values',
            'Objectives',
        ]);
        $response->assertSee($company['positioning']);

        foreach ($about['values'] as $value) {
            $response->assertSee($value['title'])->assertSee($value['text']);
        }
        foreach ($about['objectives'] as $objective) {
            $response->assertSee($objective);
        }
        $response->assertDontSee(':company');
    }

    public function test_the_approved_working_statements_are_used(): void
    {
        $about = config('eyecare.about');

        $this->assertSame(['Compassion', 'Excellence', 'Integrity', 'Accessibility', 'Innovation', 'Community Impact'], array_column($about['values'], 'title'));
        $this->assertCount(6, $about['objectives']);
        $this->assertStringStartsWith('To become a trusted and leading provider of accessible eye-care services', $about['vision']);
        $this->assertStringStartsWith('To promote better vision health', $about['mission']);
    }

    public function test_the_statements_come_from_configuration_so_management_can_revise_them(): void
    {
        config([
            'eyecare.company.name' => 'Renamed Eye Clinic',
            'eyecare.company.motto' => 'Revised motto',
            'eyecare.about.introduction' => [':company introduction text.'],
            'eyecare.about.vision' => 'Revised vision',
            'eyecare.about.mission' => 'Revised mission',
            'eyecare.about.values' => [['icon' => 'heart', 'title' => 'Revised value', 'text' => 'Value description']],
            'eyecare.about.objectives' => ['Revised objective'],
        ]);

        $this->get(route('about'))
            ->assertSee(['Renamed Eye Clinic introduction text.', 'Revised motto', 'Revised vision', 'Revised mission', 'Revised value', 'Revised objective'])
            ->assertDontSee('Clearer Vision, Healthier Lives.');
    }

    public function test_values_from_the_configuration_are_escaped(): void
    {
        config(['eyecare.company.motto' => '<script>alert(1)</script>']);

        $this->get(route('about'))->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_every_value_icon_exists(): void
    {
        $iconComponent = file_get_contents(resource_path('views/components/ui/icon.blade.php'));

        foreach (config('eyecare.about.values') as $value) {
            $this->assertStringContainsString("'{$value['icon']}' =>", $iconComponent, "Unknown icon: {$value['icon']}");
        }
    }
}
