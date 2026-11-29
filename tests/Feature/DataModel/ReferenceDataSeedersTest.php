<?php

namespace Tests\Feature\DataModel;

use App\Models\GalleryCategory;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\GalleryCategoriesSeeder;
use Database\Seeders\ServicesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferenceDataSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_seeder_creates_the_six_draft_services_in_order(): void
    {
        $this->seed(ServicesSeeder::class);

        $this->assertSame(
            ['Vision Screening', 'School Eye Screening Programmes', 'Corporate and Workplace Eye Screening', 'Community Eye Screening', 'Eye Health Education and Awareness', 'Organisational Eye Care Programmes'],
            Service::bookable()->pluck('name')->all(),
        );
        $this->assertSame(0, Service::whereNotNull('typical_duration_minutes')->count(), 'No durations until the company confirms them.');
    }

    public function test_services_seeder_is_idempotent_and_keeps_administrator_edits(): void
    {
        $this->seed(ServicesSeeder::class);
        Service::where('slug', 'vision-screening')->update(['name' => 'Vision testing', 'summary' => 'Edited by an administrator.']);

        $this->seed(ServicesSeeder::class);

        $this->assertSame(6, Service::count());
        $this->assertSame('Vision testing', Service::where('slug', 'vision-screening')->value('name'));
    }

    public function test_services_seeder_updates_unedited_services_from_the_earlier_catalogue_and_leaves_others_alone(): void
    {
        Service::factory()->create(['slug' => 'vision-screening', 'name' => 'Vision screening', 'summary' => 'Visual acuity testing to identify short- or long-sightedness and other vision problems.', 'typical_duration_minutes' => 120]);
        Service::factory()->create(['slug' => 'general-eye-screening', 'name' => 'General eye screening']);

        $this->seed(ServicesSeeder::class);

        $vision = Service::where('slug', 'vision-screening')->first();
        $this->assertSame('Vision Screening', $vision->name);
        $this->assertSame(10, $vision->sort_order);
        $this->assertNull($vision->typical_duration_minutes);
        $this->assertTrue(Service::where('slug', 'general-eye-screening')->value('is_active'), 'Earlier services are not removed or deactivated automatically.');
        $this->assertSame(7, Service::count());
    }

    public function test_gallery_categories_seeder_creates_the_suggested_categories_once(): void
    {
        $this->seed(GalleryCategoriesSeeder::class);
        $this->seed(GalleryCategoriesSeeder::class);

        $this->assertSame(
            ['Schools', 'Corporate', 'Community', 'Awareness Programmes'],
            GalleryCategory::orderBy('sort_order')->pluck('name')->all(),
        );
    }

    public function test_demo_users_are_not_created_without_a_configured_password(): void
    {
        config(['eyecare.demo.user_password' => null]);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseMissing('users', ['email' => 'admin@eyecare.test']);
    }

    public function test_demo_users_are_created_with_the_configured_password(): void
    {
        config(['eyecare.demo.user_password' => 'DemoPassword2026']);

        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(User::where('email', 'admin@eyecare.test')->firstOrFail()->isAdmin());
        $this->assertTrue(User::where('email', 'client@eyecare.test')->firstOrFail()->isClient());
    }
}
