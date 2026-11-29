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

    public function test_services_seeder_creates_the_five_core_screening_services_in_order(): void
    {
        $this->seed(ServicesSeeder::class);

        $this->assertSame(
            ['Visual Acuity Assessment', 'Colour Vision Testing', 'Depth Perception and Binocular Vision Assessment', 'Refraction Assessment', 'Anterior and Posterior Eye Examination'],
            Service::bookable()->pluck('name')->all(),
        );
        $this->assertSame(0, Service::whereNotNull('typical_duration_minutes')->count(), 'No durations until the company confirms them.');
    }

    public function test_services_seeder_is_idempotent_and_keeps_administrator_edits(): void
    {
        $this->seed(ServicesSeeder::class);
        Service::where('slug', 'refraction-assessment')->update(['name' => 'Refraction check']);

        $this->seed(ServicesSeeder::class);

        $this->assertSame(5, Service::count());
        $this->assertSame('Refraction check', Service::where('slug', 'refraction-assessment')->value('name'));
    }

    public function test_services_seeder_deactivates_unedited_earlier_drafts_but_never_edited_or_deleted_services(): void
    {
        $untouched = Service::factory()->create(['slug' => 'school-eye-screening', 'summary' => 'Organised screening programmes for schools to promote eye health among students and encourage early identification of possible vision problems.']);
        $edited = Service::factory()->create(['slug' => 'general-eye-screening', 'summary' => 'Our own wording, edited by an administrator.']);

        $this->seed(ServicesSeeder::class);

        $this->assertFalse($untouched->fresh()->is_active, 'An untouched earlier draft is deactivated.');
        $this->assertTrue($edited->fresh()->is_active, 'An edited service is left alone.');
        $this->assertSame(7, Service::count(), 'Nothing is deleted.');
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
