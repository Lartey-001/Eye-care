<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Reference data runs in every environment (each seeder is idempotent);
     * demonstration data only outside production.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            ServicesSeeder::class,
            GalleryCategoriesSeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call(DemoUsersSeeder::class);
        }
    }
}
