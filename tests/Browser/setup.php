<?php

/*
 * Prepares the TEST database for the browser regression scenarios (tests/Browser/README.md).
 *
 * - Refuses to run against any database other than eye_care_testing.
 * - Rebuilds it (migrate:fresh --seed): the test database is disposable, PHPUnit rebuilds it too.
 * - Creates test-only accounts, staff, bookings for every status scenario and two generated photos,
 *   and writes the QA administrator's TOTP secret to the git-ignored output directory.
 *
 * Usage: php tests/Browser/setup.php [output-directory]
 */

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

const TEST_DATABASE = 'eye_care_testing';

// Set before Laravel loads .env: existing environment variables take precedence over .env values.
putenv('DB_DATABASE='.TEST_DATABASE);
$_ENV['DB_DATABASE'] = $_SERVER['DB_DATABASE'] = TEST_DATABASE;

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (app()->isProduction() || DB::getDatabaseName() !== TEST_DATABASE) {
    fwrite(STDERR, 'Refusing to run: the browser scenarios may only use the '.TEST_DATABASE." database in a non-production environment.\n");
    exit(1);
}

$output = rtrim($argv[1] ?? __DIR__.'/output', '/\\');
@mkdir($output.'/img', 0777, true);
@mkdir($output.'/shots', 0777, true);

Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
Artisan::call('cache:clear');

// Test-only accounts (passwords are also in tests/Browser/lib/env.mjs; they exist only in the test database).
$admin = User::factory()->adminWithTwoFactor()->create(['name' => 'QA Administrator', 'email' => 'qa-admin@acuvista.test', 'password' => 'QaAdmin-Pass-2026']);
User::factory()->client()->create(['name' => 'QA Client', 'email' => 'qa-client@acuvista.test', 'password' => 'QaClient-Pass-2026']);
file_put_contents($output.'/admin-totp-secret.txt', decrypt($admin->two_factor_secret));

$esi = StaffProfile::factory()->create(['name' => 'Nurse Esi', 'email' => 'esi@acuvista.test']);
StaffProfile::factory()->create(['name' => 'Dr Kwame', 'email' => 'kwame@acuvista.test']);

// Scenario 02 schedules the guest request from scenario 01 (preferred date = today + 14 days, UTC) with Nurse Esi;
// this activity on the same day makes the staff-clash warning appear.
$clash = Booking::factory()->scheduledOn(gmdate('Y-m-d', time() + 14 * 86400), '09:00', '13:00')
    ->create(['contact_name' => 'Clash Test School', 'location' => 'Clash venue']);
$clash->staff()->attach($esi->id);

// Scenario 08: one booking per remaining status transition.
$yesterday = now()->subDay()->toDateString();
$make = fn ($factory, string $name) => $factory->create(['contact_name' => $name, 'contact_email' => strtolower(str_replace(' ', '.', $name)).'@example.com'])->reference;
$refs = [
    'decline' => $make(Booking::factory(), 'Decline Test'),
    'cancel' => $make(Booking::factory(), 'Cancel Test'),
    'postpone' => $make(Booking::factory()->withStatus(BookingStatus::Confirmed), 'Postpone Test'),
    'complete' => $make(Booking::factory()->scheduledOn($yesterday), 'Complete Test'),
    'dnp' => $make(Booking::factory()->scheduledOn($yesterday), 'Noshow Test'),
];
file_put_contents($output.'/status-refs.json', json_encode($refs, JSON_PRETTY_PRINT));

// Two generated photographs for the gallery upload scenario.
foreach ([['school-day', 1600, 1067, [21, 158, 173]], ['awareness-talk', 1200, 900, [16, 43, 70]]] as [$name, $width, $height, $rgb]) {
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, ...$rgb));
    imagefilledellipse($image, intdiv($width, 2), intdiv($height, 2), intdiv($width, 3), intdiv($height, 3), imagecolorallocate($image, 81, 210, 193));
    imagejpeg($image, "{$output}/img/{$name}.jpg", 88);
}

echo 'Test database '.DB::getDatabaseName()." prepared.\n";
