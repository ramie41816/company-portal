<?php

namespace Database\Seeders;

use App\Models\Inquiry;
use App\Models\Service;
use App\Services\PortalService;
use Database\Seeders\Support\SampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Sample portal data: the public services list and a spread of customer inquiries.
 * Services are matched by slug, so re-running updates them instead of duplicating.
 */
class PortalSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->services() as $order => $service) {
            $model = Service::withTrashed()->updateOrCreate(
                ['slug' => Str::slug($service['title'])],
                $service + ['sort_order' => $order + 1, 'is_active' => true, 'images' => []]
            );

            if ($model->trashed()) {
                $model->restore();
            }
        }

        $this->topUpServices();
        $this->command?->info('Portal services: ' . Service::count() . ' active, ' . Service::onlyTrashed()->count() . ' archived');

        if (Inquiry::withTrashed()->exists()) {
            $this->command?->warn('Inquiries already exist; hand-written sample inquiries skipped.');
        } else {
            $this->seedExampleInquiries();
        }

        $this->topUpInquiries();
        PortalService::clearPendingInquiriesCache();

        $this->command?->info('Inquiries: ' . Inquiry::count() . ' active, ' . Inquiry::onlyTrashed()->count() . ' archived');
    }

    /**
     * Generated services so the Services and Archived Services lists span several pages.
     */
    private function topUpServices(): void
    {
        $faker = SampleData::faker();
        $areas = ['Residential', 'Commercial', 'Condominium', 'Office', 'Restaurant', 'Warehouse', 'School', 'Clinic'];
        $kinds = [
            ['Aircon Check-up', 'bi-snow'], ['Electrical Inspection', 'bi-lightning-charge'], ['Plumbing Repair', 'bi-droplet'],
            ['CCTV Maintenance', 'bi-camera-video'], ['Generator Servicing', 'bi-battery-charging'], ['Lighting Retrofit', 'bi-lightbulb'],
        ];

        $combos = [];
        foreach ($areas as $area) {
            foreach ($kinds as [$kind, $icon]) {
                $combos[] = ["{$area} {$kind}", $icon];
            }
        }

        $next = 0;
        $create = function () use (&$next, $combos, $faker) {
            // Skip titles that already exist (for example from an earlier run)
            while (Service::withTrashed()->where('slug', Str::slug($combos[$next][0]))->exists()) {
                $next++;
            }

            [$title, $icon] = $combos[$next++];

            return Service::create([
                'title' => $title,
                'slug' => Str::slug($title),
                'icon_class' => $icon,
                'short_description' => "Scheduled {$title} visits by our certified team.",
                'full_description' => $faker->paragraph(4),
                'features' => $faker->randomElements(['Same-day booking', 'Service report', 'Warranty on parts', 'Licensed technicians', 'Flexible schedule', 'Free estimate'], 3),
                'images' => [],
                'is_active' => $faker->boolean(85),
                'sort_order' => Service::withTrashed()->max('sort_order') + 1,
            ]);
        };

        while (Service::count() < SampleData::ACTIVE_TARGET) {
            $create();
        }

        while (Service::onlyTrashed()->count() < SampleData::ARCHIVED_TARGET) {
            $create()->delete();
        }
    }

    /**
     * Generated inquiries so the Inquiries and Archived Inquiries lists span several pages.
     */
    private function topUpInquiries(): void
    {
        $faker = SampleData::faker();

        $create = function () use ($faker) {
            $submittedAt = now()->subDays($faker->numberBetween(0, 45))->setTime($faker->numberBetween(8, 18), $faker->numberBetween(0, 59));
            $first = $faker->firstName();
            $last = $faker->lastName();

            $inquiry = Inquiry::create([
                'reference_id' => 'INQ-' . $submittedAt->format('Ymd') . '-' . strtoupper(Str::random(5)),
                'name' => "{$first} {$last}",
                'phone' => SampleData::phone(),
                'email' => $faker->boolean(75) ? Str::lower("{$first}.{$last}") . '@example.com' : null,
                'service_type' => SampleData::serviceType(),
                'address' => $faker->streetAddress() . ', ' . $faker->city(),
                'notes' => $faker->boolean(70) ? $faker->sentence(10) : null,
                'status' => 'pending',
            ]);
            $inquiry->forceFill(['created_at' => $submittedAt])->saveQuietly();

            // Older inquiries are more likely to have been handled
            $status = $submittedAt->lt(now()->subDays(7))
                ? $faker->randomElement(['facilitated', 'completed', 'completed', 'cancelled'])
                : $faker->randomElement(['pending', 'pending', 'facilitated']);

            if ($status !== 'pending') {
                $inquiry->update(['status' => $status]);
            }

            return $inquiry;
        };

        while (Inquiry::count() < SampleData::ACTIVE_TARGET) {
            $create();
        }

        while (Inquiry::onlyTrashed()->count() < SampleData::ARCHIVED_TARGET) {
            $create()->delete();
        }
    }

    private function seedExampleInquiries(): void
    {
        foreach ($this->inquiries() as $data) {
            $submittedAt = now()->subDays($data['days_ago'])->setTime(rand(8, 17), rand(0, 59));

            $inquiry = Inquiry::create([
                // Same format as Inquiry::generateReferenceId(), but dated to the backdated submission
                'reference_id' => 'INQ-' . $submittedAt->format('Ymd') . '-' . strtoupper(Str::random(5)),
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'service_type' => $data['service'],
                'address' => $data['address'],
                'notes' => $data['notes'],
                'status' => 'pending',
            ]);

            // Spread submissions over the last two weeks so lists and dashboards look realistic
            $inquiry->forceFill(['created_at' => $submittedAt])->saveQuietly();

            if ($data['status'] !== 'pending') {
                $inquiry->update(['status' => $data['status']]);
            }
        }
    }

    private function services(): array
    {
        return [
            [
                'title' => 'Aircon Cleaning & Maintenance',
                'icon_class' => 'bi-snow',
                'short_description' => 'Preventive cleaning and check-ups for window, split and ceiling-mounted units.',
                'full_description' => 'Our technicians clean filters, coils and drain lines, check refrigerant pressure and electrical connections, and report any parts that need attention.',
                'features' => ['Chemical and general cleaning', 'Freon level check', 'Drain line flushing', 'Service report after every visit'],
            ],
            [
                'title' => 'Aircon Installation',
                'icon_class' => 'bi-wind',
                'short_description' => 'Supply and installation of new units, including piping, brackets and wiring.',
                'full_description' => 'We size the unit for the room, install it to manufacturer standards, and test cooling performance before handover.',
                'features' => ['Site survey and sizing', 'Copper piping and insulation', 'Dedicated breaker wiring', 'Performance test on handover'],
            ],
            [
                'title' => 'Electrical Works',
                'icon_class' => 'bi-lightning-charge',
                'short_description' => 'Wiring, panel upgrades, lighting and troubleshooting for homes and offices.',
                'full_description' => 'Licensed electricians handle new circuits, breaker panel upgrades, lighting fit-outs and fault finding, with safety testing on every job.',
                'features' => ['Panel and breaker upgrades', 'Lighting installation', 'Fault troubleshooting', 'Insulation resistance testing'],
            ],
            [
                'title' => 'Plumbing Services',
                'icon_class' => 'bi-droplet',
                'short_description' => 'Leak repairs, fixture installation and pipe replacement.',
                'full_description' => 'From dripping faucets to full pipe re-routing, we diagnose the cause and fix it with durable materials.',
                'features' => ['Leak detection and repair', 'Fixture installation', 'Pipe replacement', 'Water pump servicing'],
            ],
            [
                'title' => 'CCTV Installation',
                'icon_class' => 'bi-camera-video',
                'short_description' => 'Camera systems with remote viewing for homes, shops and offices.',
                'full_description' => 'We plan camera coverage, install and configure the recorder, and set up remote viewing on your phone.',
                'features' => ['Coverage planning', 'HD and night-vision cameras', 'Mobile remote viewing', 'Recorder setup and training'],
            ],
        ];
    }

    private function inquiries(): array
    {
        return [
            ['name' => 'Maria Santos', 'phone' => '09170001001', 'email' => 'maria.santos@example.com', 'service' => 'Aircon Cleaning & Maintenance', 'address' => 'Unit 4B, Mabini St., Makati City', 'notes' => 'Two split-type units, last cleaned a year ago.', 'status' => 'pending', 'days_ago' => 0],
            ['name' => 'Jose Reyes', 'phone' => '09170001002', 'email' => 'jose.reyes@example.com', 'service' => 'Electrical Works', 'address' => '12 Rizal Ave., Pasig City', 'notes' => 'Breaker trips when the oven and aircon run together.', 'status' => 'pending', 'days_ago' => 1],
            ['name' => 'Angela Cruz', 'phone' => '09170001003', 'email' => null, 'service' => 'Plumbing Services', 'address' => '88 Kalayaan Rd., Quezon City', 'notes' => 'Leak under the kitchen sink.', 'status' => 'pending', 'days_ago' => 2],
            ['name' => 'Ramon Dela Paz', 'phone' => '09170001004', 'email' => 'ramon.dp@example.com', 'service' => 'Aircon Installation', 'address' => '5 Acacia Lane, Taguig City', 'notes' => 'New 1.5HP inverter split for the master bedroom.', 'status' => 'facilitated', 'days_ago' => 3],
            ['name' => 'Liza Mendoza', 'phone' => '09170001005', 'email' => 'liza.mendoza@example.com', 'service' => 'CCTV Installation', 'address' => '201 Shaw Blvd., Mandaluyong City', 'notes' => 'Four cameras for a small store, need phone viewing.', 'status' => 'facilitated', 'days_ago' => 5],
            ['name' => 'Carlo Bautista', 'phone' => '09170001006', 'email' => 'carlo.b@example.com', 'service' => 'Aircon Cleaning & Maintenance', 'address' => '33 Ortigas Ext., Cainta', 'notes' => 'Office with six ceiling-mounted units.', 'status' => 'completed', 'days_ago' => 8],
            ['name' => 'Grace Villanueva', 'phone' => '09170001007', 'email' => 'grace.v@example.com', 'service' => 'Electrical Works', 'address' => '9 Sampaguita St., Marikina City', 'notes' => 'Add outlets in the home office.', 'status' => 'completed', 'days_ago' => 10],
            ['name' => 'Paolo Garcia', 'phone' => '09170001008', 'email' => null, 'service' => 'Plumbing Services', 'address' => '17 Luna St., Manila', 'notes' => 'Customer found another provider.', 'status' => 'cancelled', 'days_ago' => 13],
        ];
    }
}
