<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Sample data for trying the portal: staff users, services, inquiries, quotations and schedules.
 * Runs automatically from DatabaseSeeder outside production, or on its own with:
 *   php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            PortalSeeder::class,
            QuotationSeeder::class,
            ScheduleSeeder::class,
        ]);
    }
}
