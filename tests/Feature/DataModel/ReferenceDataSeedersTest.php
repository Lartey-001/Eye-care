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

    public function test_services_seeder_creates_the_four_services_from_the_client_document(): void
    {
        $this->seed(ServicesSeeder::class);

        $this->assertSame(
            ['General eye screening', 'Vision screening', 'Comprehensive screening', 'Eye-health awareness programme'],
            Service::bookable()->pluck('name')->all(),
        );
    }

    public function test_services_seeder_is_idempotent_and_keeps_administrator_edits(): void
    {
        $this->seed(ServicesSeeder::class);
        Service::where('slug', 'vision-screening')->update(['name' => 'Vision testing']);

        $this->seed(ServicesSeeder::class);

        $this->assertSame(4, Service::count());
        $this->assertSame('Vision testing', Service::where('slug', 'vision-screening')->value('name'));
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
