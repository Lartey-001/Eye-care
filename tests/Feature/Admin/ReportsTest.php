<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingStatus;
use App\Enums\RequestType;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Feedback;
use App\Models\ScreeningOutcome;
use App\Models\Service;
use App\Models\User;
use App\Services\CsvWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-22 10:00:00');
        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    /**
     * Two school requests and one individual request in October, one request outside the period,
     * one unverified guest request, and a completed activity in October with outcome and feedback.
     */
    private function seedActivity(): Booking
    {
        $screening = Service::factory()->create(['name' => 'School screening']);
        $individual = Service::factory()->create(['name' => 'Individual check']);

        Booking::factory()->group(RequestType::School)->for($screening)->create(['created_at' => '2026-10-05 09:00', 'estimated_participants' => 120]);
        Booking::factory()->for($individual)->withStatus(BookingStatus::Declined)->create(['created_at' => '2026-10-20 09:00', 'estimated_participants' => 1]);
        Booking::factory()->for($screening)->create(['created_at' => '2025-01-10 09:00']);
        Booking::factory()->unverified()->for($screening)->create(['created_at' => '2026-10-21 09:00']);

        $completed = Booking::factory()->group(RequestType::School)->for($screening)->withStatus(BookingStatus::Completed)->create([
            'created_at' => '2026-09-01 09:00',
            'scheduled_date' => '2026-10-15',
            'estimated_participants' => 80,
            'organisation_name' => '=HYPERLINK("http://evil.test")',
        ]);
        ScreeningOutcome::factory()->for($completed)->create(['people_screened' => 75, 'referrals_made' => 9]);
        Feedback::factory()->for($completed)->create(['rating' => 4]);

        return $completed;
    }

    public function test_the_report_shows_totals_and_breakdowns_for_the_period(): void
    {
        $this->seedActivity();

        $response = $this->actingAs($this->admin)->get(route('admin.reports.index', ['from' => '2026-10-01', 'to' => '2026-10-31']))->assertOk();

        $totals = $response->viewData('totals');
        $this->assertSame(2, $totals['requests']);
        $this->assertSame(121, $totals['participants_estimated']);
        $this->assertSame(1, $totals['activities_completed']);
        $this->assertSame(75, $totals['people_screened']);
        $this->assertSame(9, $totals['referrals_made']);
        $this->assertSame(1, $totals['feedback_count']);
        $this->assertSame(4.0, $totals['average_rating']);

        $this->assertSame(['Pending Review' => 1, 'Declined' => 1], $response->viewData('byStatus')->filter()->all());
        $this->assertEquals(['School' => 1, 'Individual' => 1], $response->viewData('byType')->all());
        $this->assertEquals(['School screening' => 1, 'Individual check' => 1], $response->viewData('byService')->all());
        $this->assertSame(['Oct 2026' => 2], $response->viewData('byMonth')->all());

        $response->assertSee('Download summary (CSV)')->assertSee('4 / 5');
    }

    public function test_the_default_period_is_the_last_twelve_months_with_every_month_shown(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.reports.index'))->assertOk();

        $months = $response->viewData('byMonth');
        $this->assertCount(12, $months);
        $this->assertSame('Dec 2025', $months->keys()->first());
        $this->assertSame('Nov 2026', $months->keys()->last());
        $response->assertSee('No requests in this period.');
    }

    public function test_the_period_is_validated(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.reports.index', ['from' => '2026-10-10', 'to' => '2026-10-01']))->assertSessionHasErrors('to');
        $this->get(route('admin.reports.index', ['from' => '2027-01-01']))->assertSessionHasErrors('from');
        $this->get(route('admin.reports.index', ['from' => '2015-01-01', 'to' => '2026-01-01']))->assertSessionHasErrors(['from' => 'Choose a period of five years or less.']);
    }

    public function test_the_summary_exports_as_csv_and_is_audited(): void
    {
        $this->seedActivity();

        $response = $this->actingAs($this->admin)->get(route('admin.reports.export', ['type' => 'summary', 'from' => '2026-10-01', 'to' => '2026-10-31']));

        $response->assertOk()->assertDownload('eye-care-summary-2026-10-01-to-2026-10-31.csv');
        $this->assertStringStartsWith('text/csv', $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFSection,Measure,Value\n", $csv);
        $this->assertStringContainsString("Totals,\"Requests received\",2\n", $csv);
        $this->assertStringContainsString("Totals,\"People screened\",75\n", $csv);
        $this->assertStringContainsString("\"Requests by service\",\"School screening\",1\n", $csv);

        $log = AuditLog::sole();
        $this->assertSame('report.exported', $log->action);
        $this->assertEquals(['type' => 'summary', 'from' => '2026-10-01', 'to' => '2026-10-31'], $log->new_values);
    }

    public function test_the_bookings_export_has_one_row_per_request_without_contact_details(): void
    {
        $completed = $this->seedActivity();

        $csv = $this->actingAs($this->admin)
            ->get(route('admin.reports.export', ['type' => 'bookings', 'from' => '2026-09-01', 'to' => '2026-10-31']))
            ->assertOk()
            ->streamedContent();

        $lines = array_values(array_filter(explode("\n", trim(substr($csv, 3)))));
        $this->assertCount(4, $lines, 'Heading plus the three verified requests received in September and October.');
        $this->assertSame('Reference,Received,Status,"Request type",Service,Organisation,Location,"Estimated participants","Preferred date","Activity date","People screened","Referrals made","Feedback rating"', $lines[0]);

        $row = str_getcsv($lines[1], escape: '');
        $this->assertSame($completed->reference, $row[0]);
        $this->assertSame(['Completed', 'School', 'School screening'], [$row[2], $row[3], $row[4]]);
        $this->assertSame(['2026-10-15', '75', '9', '4'], [$row[9], $row[10], $row[11], $row[12]]);

        // Text typed by the public cannot run as a spreadsheet formula.
        $this->assertSame('\'=HYPERLINK("http://evil.test")', $row[5]);

        $this->assertStringNotContainsString($completed->contact_email, $csv);
        $this->assertStringNotContainsString($completed->contact_phone, $csv);
    }

    public function test_an_empty_bookings_export_still_has_headings(): void
    {
        $csv = $this->actingAs($this->admin)->get(route('admin.reports.export', ['type' => 'bookings']))->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBFReference,Received,", $csv);
    }

    public function test_csv_cells_neutralise_formulas_but_keep_numbers(): void
    {
        $this->assertSame("'=1+1", CsvWriter::cell('=1+1'));
        $this->assertSame("'+233 20 000", CsvWriter::cell('+233 20 000'));
        $this->assertSame("'-5", CsvWriter::cell('-5'));
        $this->assertSame("'@SUM(A1)", CsvWriter::cell('@SUM(A1)'));
        $this->assertSame("'\tx", CsvWriter::cell("\tx"));
        $this->assertSame('-5', CsvWriter::cell(-5));
        $this->assertSame('4.5', CsvWriter::cell(4.5));
        $this->assertSame('', CsvWriter::cell(null));
        $this->assertSame('Accra', CsvWriter::cell('Accra'));
    }

    public function test_unknown_export_types_and_clients_are_refused(): void
    {
        $this->actingAs($this->admin)->get('/admin/reports/export/users')->assertNotFound();

        $client = User::factory()->client()->create();
        $this->actingAs($client)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($client)->get(route('admin.reports.export', ['type' => 'bookings']))->assertForbidden();
        $this->assertSame(0, AuditLog::count());
    }
}
