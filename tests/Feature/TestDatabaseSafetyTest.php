<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Proves the test suite runs against the dedicated MySQL test database.
 *
 * RefreshDatabase rebuilds the schema once per run and wraps each test in a
 * transaction that is rolled back afterwards, so tests never leave data behind.
 */
class TestDatabaseSafetyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Asks the live connection (not just the config) which database it is using.
     */
    public function test_tests_are_connected_to_the_dedicated_mysql_test_database(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('eye_care_testing', DB::connection()->getDatabaseName());
    }

    public function test_migrations_have_run_on_the_test_database(): void
    {
        $this->assertDatabaseCount('users', 0);
    }
}
