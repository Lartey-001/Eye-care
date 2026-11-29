<?php

namespace Tests\Feature\DataModel;

use App\Enums\ActorType;
use App\Enums\BookingStatus;
use App\Enums\OrganisationType;
use App\Enums\RequestType;
use App\Models\Booking;
use App\Models\BookingAlternative;
use App\Models\BookingStatusHistory;
use App\Models\ConsentRecord;
use App\Models\GalleryEntry;
use App\Models\Organisation;
use App\Models\OrganisationContact;
use App\Models\ScreeningOutcome;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_client_owns_their_bookings(): void
    {
        $client = User::factory()->client()->create();
        Booking::factory()->forClient($client)->count(2)->create();
        Booking::factory()->create();

        $bookings = $client->bookings()->with('user')->get();

        $this->assertCount(2, $bookings);
        $this->assertTrue($bookings->every(fn (Booking $booking) => $booking->user->is($client)));
    }

    public function test_a_booking_casts_its_enums_and_dates(): void
    {
        $booking = Booking::factory()->group(RequestType::Church)->withStatus(BookingStatus::Scheduled)->create()->fresh();

        $this->assertSame(RequestType::Church, $booking->request_type);
        $this->assertSame(OrganisationType::Church, $booking->organisation_type);
        $this->assertSame(BookingStatus::Scheduled, $booking->status);
        $this->assertNotNull($booking->scheduled_date);
        $this->assertTrue($booking->isGroupRequest());
        $this->assertSame($booking->organisation_name, $booking->displayName());
    }

    public function test_an_organisation_has_contacts_and_bookings(): void
    {
        $organisation = Organisation::factory()->ofType(OrganisationType::School)->create();
        OrganisationContact::factory()->for($organisation)->primary()->create(['name' => 'Head Teacher']);
        OrganisationContact::factory()->for($organisation)->create();
        Booking::factory()->forOrganisation($organisation)->create();

        $this->assertCount(2, $organisation->contacts);
        $this->assertSame('Head Teacher', $organisation->primaryContact->name);
        $this->assertSame(RequestType::School, $organisation->bookings->first()->request_type);
    }

    public function test_booking_status_history_is_returned_in_chronological_order(): void
    {
        $booking = Booking::factory()->create();
        $admin = User::factory()->admin()->create();

        BookingStatusHistory::factory()->for($booking)->create(['to_status' => BookingStatus::PendingReview]);
        BookingStatusHistory::factory()->for($booking)->create([
            'from_status' => BookingStatus::PendingReview,
            'to_status' => BookingStatus::Declined,
            'changed_by' => $admin->id,
            'actor_type' => ActorType::Admin,
            'reason' => 'No availability in that region',
        ]);

        $history = $booking->statusHistories()->with('changedBy')->get();

        $this->assertSame([BookingStatus::PendingReview, BookingStatus::Declined], $history->pluck('to_status')->all());
        $this->assertTrue($history->last()->changedBy->is($admin));
        $this->assertSame('No availability in that region', $history->last()->reason);
    }

    public function test_staff_are_assigned_to_bookings_through_the_pivot(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Confirmed)->create();
        $optometrist = StaffProfile::factory()->create();
        $admin = User::factory()->admin()->create();

        $booking->staff()->attach($optometrist, ['assigned_by' => $admin->id, 'role_on_activity' => 'Lead optometrist']);

        $this->assertSame('Lead optometrist', $booking->staff->first()->pivot->role_on_activity);
        $this->assertTrue($optometrist->bookings->first()->is($booking));
    }

    public function test_a_booking_has_alternatives_outcome_and_feedback(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Completed)->create();
        BookingAlternative::factory()->for($booking)->create();
        ScreeningOutcome::factory()->for($booking)->create(['people_screened' => 120, 'referrals_made' => 9]);
        $booking->feedback()->create(['rating' => 5, 'comments' => 'Very well organised.']);

        $booking->refresh();

        $this->assertCount(1, $booking->alternatives);
        $this->assertTrue($booking->alternatives->first()->isPending());
        $this->assertSame(120, $booking->screeningOutcome->people_screened);
        $this->assertSame(5, $booking->feedback->rating);
    }

    public function test_a_soft_deleted_service_still_resolves_on_its_bookings(): void
    {
        $service = Service::factory()->create(['name' => 'Retired service']);
        $booking = Booking::factory()->for($service)->create();

        $service->delete();

        $this->assertSame('Retired service', $booking->fresh()->service->name);
    }

    public function test_gallery_entry_links_to_its_category_and_consent(): void
    {
        $consent = ConsentRecord::factory()->create();
        $entries = GalleryEntry::factory()->count(3)->for($consent)->create();

        $this->assertCount(3, $consent->galleryEntries);
        $this->assertNotNull($entries->first()->category);
        $this->assertTrue($entries->first()->consentRecord->is($consent));
    }
}
