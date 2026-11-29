<?php

namespace Tests;

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * The only database the automated tests are ever allowed to touch.
     */
    private const TEST_DATABASE = 'eye_care_testing';

    /**
     * Seed required reference data (roles and permissions) whenever RefreshDatabase runs.
     */
    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    /**
     * Boot the application for a test, then refuse to continue unless it is
     * connected to the dedicated test database.
     *
     * This runs BEFORE traits such as RefreshDatabase wipe the tables, so a
     * misconfiguration can never erase the development database.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");

        if ($database !== self::TEST_DATABASE) {
            throw new RuntimeException(sprintf(
                'Refusing to run tests against database "%s" (connection "%s"). Tests must use "%s". Check phpunit.xml.',
                $database,
                $connection,
                self::TEST_DATABASE,
            ));
        }

        return $app;
    }
}
