<?php

namespace Tests\Feature\DataModel;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingAlternative;
use App\Models\BookingStatusHistory;
use App\Models\ConsentRecord;
use App\Models\GalleryEntry;
use App\Models\ScreeningOutcome;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_references_are_unique(): void
    {
        Booking::factory()->create(['reference' => 'EC-2026-0142']);

        $this->expectException(QueryException::class);
        Booking::factory()->create(['reference' => 'EC-2026-0142']);
    }

    public function test_a_booking_has_at_most_one_screening_outcome(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Completed)->create();
        ScreeningOutcome::factory()->for($booking)->create();

        $this->expectException(QueryException::class);
        ScreeningOutcome::factory()->for($booking)->create();
    }

    public function test_the_same_staff_member_cannot_be_assigned_twice_to_one_booking(): void
    {
        $booking = Booking::factory()->create();
        $staff = StaffProfile::factory()->create();
        $booking->staff()->attach($staff);

        $this->expectException(QueryException::class);
        $booking->staff()->attach($staff);
    }

    public function test_deleting_a_user_keeps_their_bookings_but_unlinks_them(): void
    {
        $client = User::factory()->client()->create();
        $booking = Booking::factory()->forClient($client)->create();

        $client->delete();

        $this->assertModelExists($booking);
        $this->assertNull($booking->fresh()->user_id);
    }

    public function test_soft_deleting_a_booking_keeps_its_history(): void
    {
        $booking = Booking::factory()->create();
        BookingStatusHistory::factory()->for($booking)->create();

        $booking->delete();

        $this->assertSoftDeleted($booking);
        $this->assertDatabaseCount('booking_status_histories', 1);
    }

    public function test_permanently_deleting_a_booking_removes_its_dependent_records(): void
    {
        $booking = Booking::factory()->create();
        BookingStatusHistory::factory()->for($booking)->create();
        BookingAlternative::factory()->for($booking)->create();
        $booking->staff()->attach(StaffProfile::factory()->create());

        $booking->forceDelete();

        $this->assertDatabaseCount('booking_status_histories', 0);
        $this->assertDatabaseCount('booking_alternatives', 0);
        $this->assertDatabaseCount('booking_staff', 0);
    }

    public function test_a_service_with_bookings_cannot_be_permanently_deleted(): void
    {
        $service = Service::factory()->create();
        Booking::factory()->for($service)->create();

        $this->expectException(QueryException::class);
        $service->forceDelete();
    }

    public function test_consent_evidence_cannot_be_deleted_while_a_photograph_relies_on_it(): void
    {
        $consent = ConsentRecord::factory()->create();
        GalleryEntry::factory()->for($consent)->create();

        $this->expectException(QueryException::class);
        $consent->delete();
    }

    public function test_workflow_columns_cannot_be_mass_assigned_on_a_booking(): void
    {
        $this->expectException(MassAssignmentException::class);

        Booking::make(['status' => BookingStatus::Completed->value]);
    }

    public function test_publication_columns_cannot_be_mass_assigned_on_a_gallery_entry(): void
    {
        $this->expectException(MassAssignmentException::class);

        GalleryEntry::make(['is_published' => true]);
    }

    public function test_unverified_guest_requests_are_excluded_from_the_review_queue(): void
    {
        $verified = Booking::factory()->create();
        Booking::factory()->unverified()->create();

        $this->assertSame([$verified->id], Booking::verified()->pluck('id')->all());
    }

    public function test_only_published_gallery_entries_are_public(): void
    {
        $published = GalleryEntry::factory()->published()->create();
        GalleryEntry::factory()->create();

        $this->assertSame([$published->id], GalleryEntry::published()->pluck('id')->all());
    }

    public function test_only_active_services_are_bookable_and_they_are_ordered(): void
    {
        Service::factory()->create(['name' => 'Second', 'sort_order' => 20]);
        Service::factory()->create(['name' => 'First', 'sort_order' => 10]);
        Service::factory()->inactive()->create(['name' => 'Hidden', 'sort_order' => 1]);

        $this->assertSame(['First', 'Second'], Service::bookable()->pluck('name')->all());
    }

    public function test_a_gallery_entry_is_ready_to_publish_only_with_complete_consent_and_the_minors_question_answered(): void
    {
        $this->assertTrue(GalleryEntry::factory()->create()->isReadyToPublish());

        $this->assertFalse(GalleryEntry::factory()->withoutConsent()->create()->isReadyToPublish());
        $this->assertFalse(GalleryEntry::factory()->for(ConsentRecord::factory()->incomplete())->create()->isReadyToPublish());
        $this->assertFalse(GalleryEntry::factory()->for(ConsentRecord::factory()->notObtained())->create()->isReadyToPublish());
        $this->assertFalse(GalleryEntry::factory()->create(['minors_pictured' => null])->isReadyToPublish());
    }
}
