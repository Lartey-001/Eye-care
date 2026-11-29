<?php

namespace Tests\Feature\DataModel;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingAlternative;
use App\Models\BookingStatusHistory;
use App\Models\ClientProfile;
use App\Models\ConsentRecord;
use App\Models\Feedback;
use App\Models\GalleryCategory;
use App\Models\GalleryEntry;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Models\Organisation;
use App\Models\OrganisationContact;
use App\Models\ScreeningOutcome;
use App\Models\Service;
use App\Models\Setting;
use App\Models\StaffProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ModelFactoriesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: class-string<Model>}>
     */
    public static function models(): array
    {
        return collect([
            AuditLog::class, Booking::class, BookingAlternative::class, BookingStatusHistory::class,
            ClientProfile::class, ConsentRecord::class, Feedback::class, GalleryCategory::class,
            GalleryEntry::class, NotificationLog::class, NotificationTemplate::class, Organisation::class,
            OrganisationContact::class, ScreeningOutcome::class, Service::class, Setting::class, StaffProfile::class,
        ])->mapWithKeys(fn (string $class) => [class_basename($class) => [$class]])->all();
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    #[DataProvider('models')]
    public function test_factory_creates_a_valid_persisted_model(string $modelClass): void
    {
        $model = $modelClass::factory()->create();

        $this->assertTrue($model->exists);
        $this->assertModelExists($model);

        // Reload through Eloquent so every cast (enums, dates, JSON) is exercised against MySQL.
        $this->assertNotNull($modelClass::query()->find($model->getKey()));
    }
}
