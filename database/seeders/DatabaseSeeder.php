<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the base data the portal needs to be usable: roles, permissions and the first admin.
     * Every seeder is idempotent, so running `php artisan db:seed` again is safe.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            AdminUserSeeder::class,
        ]);

        // Sample business data is for local and testing environments only, never production
        if (! app()->environment('production')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
