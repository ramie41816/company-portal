<?php

namespace Database\Seeders;

use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Database\Seeders\Support\SampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sample quotations covering every status, each with main items and sub-items, topped up with
 * generated ones to fill several pages. Numbering follows QuotationController (QT-YYYY-0001).
 */
class QuotationSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::admins()->orderBy('id')->firstOrFail();
        $preparedBy = $admin->userInfo?->full_name ?: $admin->email;

        if (Quotation::withTrashed()->exists()) {
            $this->command?->warn('Quotations already exist; hand-written sample quotations skipped.');
        } else {
            $this->seedExamples($admin, $preparedBy);
        }

        $this->topUp($admin, $preparedBy);

        $this->command?->info('Quotations: ' . Quotation::count() . ' active, ' . Quotation::onlyTrashed()->count() . ' archived');
    }

    /**
     * Generated quotations so the list and archives span several pages. They use statuses that
     * do not need a schedule (draft, pending, emailed, approved, rejected).
     */
    private function topUp(User $admin, string $preparedBy): void
    {
        $faker = SampleData::faker();

        $create = function () use ($faker, $admin, $preparedBy) {
            return DB::transaction(function () use ($faker, $admin, $preparedBy) {
                $date = now()->subDays($faker->numberBetween(0, 90))->startOfDay();
                $client = $faker->name();
                $company = $faker->boolean(50) ? $faker->lastName() . ' ' . $faker->randomElement(['Trading', 'Enterprises', 'Corp.', 'Store', 'Holdings']) : null;
                $status = $date->lt(now()->subDays(30))
                    ? $faker->randomElement(['approved', 'rejected', 'emailed'])
                    : $faker->randomElement(['draft', 'pending', 'pending', 'emailed', 'approved']);

                $quotation = Quotation::create([
                    // Same numbering rule as QuotationController::store()
                    'quotation_number' => 'QT-' . $date->format('Y') . '-' . str_pad(Quotation::withTrashed()->max('id') + 1, 4, '0', STR_PAD_LEFT),
                    'quotation_date' => $date,
                    'valid_until' => $date->copy()->addDays(30),
                    'reference_project' => SampleData::serviceType(),
                    'prepared_by' => $preparedBy,
                    'other_info' => '<p>Prices are VAT-inclusive. 50% down payment upon approval, balance upon completion.</p>',
                    'quoted_to' => $client,
                    'client_company' => $company,
                    'client_address' => $faker->streetAddress() . ', ' . $faker->city(),
                    'client_phone' => SampleData::phone(),
                    'attention' => $client,
                    'contact_email' => $faker->boolean(80) ? $faker->unique()->safeEmail() : null,
                    'status' => $status,
                    'remarks' => $status === 'rejected' ? 'Client declined the quotation.' : null,
                    'status_modified_by' => $preparedBy,
                    'status_modified_at' => $date,
                    'created_by' => $admin->id,
                    'total' => 0,
                ]);

                $total = 0;
                $lastMainId = null;

                foreach (SampleData::lineItems() as $line) {
                    $isSub = ! empty($line['is_sub']);
                    $item = $this->addItem($quotation, $isSub ? $lastMainId : null, [$line['description'], $line['quantity'], $line['unit_price']]);
                    $total += $item->total;

                    if (! $isSub) {
                        $lastMainId = $item->id;
                    }
                }

                $quotation->update(['total' => $total]);

                return $quotation;
            });
        };

        while (Quotation::count() < SampleData::ACTIVE_TARGET) {
            $create();
        }

        while (Quotation::onlyTrashed()->count() < SampleData::ARCHIVED_TARGET) {
            $create()->delete();
        }
    }

    private function seedExamples(User $admin, string $preparedBy): void
    {
        foreach ($this->quotations() as $index => $data) {
            DB::transaction(function () use ($data, $index, $admin, $preparedBy) {
                $date = now()->subDays($data['days_ago'])->startOfDay();

                $quotation = Quotation::create([
                    'quotation_number' => 'QT-' . $date->format('Y') . '-' . str_pad($index + 1, 4, '0', STR_PAD_LEFT),
                    'quotation_date' => $date,
                    'valid_until' => $date->copy()->addDays(30),
                    'reference_project' => $data['project'],
                    'prepared_by' => $preparedBy,
                    'other_info' => '<p>Prices are VAT-inclusive. 50% down payment upon approval, balance upon completion.</p>',
                    'quoted_to' => $data['client'],
                    'client_company' => $data['company'],
                    'client_address' => $data['address'],
                    'client_phone' => $data['phone'],
                    'attention' => $data['client'],
                    'contact_email' => $data['email'],
                    'status' => $data['status'],
                    'remarks' => $data['remarks'] ?? null,
                    'status_modified_by' => $preparedBy,
                    'status_modified_at' => $date,
                    'created_by' => $admin->id,
                    'total' => 0,
                ]);

                $total = 0;

                foreach ($data['items'] as $item) {
                    $main = $this->addItem($quotation, null, $item);
                    $total += $main->total;

                    foreach ($item['subs'] ?? [] as $sub) {
                        $total += $this->addItem($quotation, $main->id, $sub)->total;
                    }
                }

                $quotation->update(['total' => $total]);
            });
        }
    }

    private function addItem(Quotation $quotation, ?int $parentId, array $item): QuotationItem
    {
        return QuotationItem::create([
            'quotation_id' => $quotation->id,
            'parent_id' => $parentId,
            'description' => $item[0],
            'quantity' => $item[1],
            'unit_price' => $item[2],
            'total' => round($item[1] * $item[2], 2),
        ]);
    }

    /**
     * Items are [description, quantity, unit price]; 'subs' holds sub-items of a main item.
     * Quotations that are ongoing or completed get a matching schedule in ScheduleSeeder.
     */
    private function quotations(): array
    {
        return [
            [
                'client' => 'Carlo Bautista', 'company' => 'Bautista Trading Co.', 'email' => 'carlo.b@example.com',
                'phone' => '09170001006', 'address' => '33 Ortigas Ext., Cainta', 'project' => 'Office aircon preventive maintenance',
                'status' => 'completed', 'days_ago' => 40,
                'items' => [
                    ['subs' => [['Filter and coil cleaning', 6, 650], ['Drain line flushing', 6, 250]], 'Ceiling-mounted aircon cleaning', 6, 1800],
                ],
            ],
            [
                'client' => 'Grace Villanueva', 'company' => null, 'email' => 'grace.v@example.com',
                'phone' => '09170001007', 'address' => '9 Sampaguita St., Marikina City', 'project' => 'Home office electrical upgrade',
                'status' => 'completed', 'days_ago' => 25,
                'items' => [
                    ['Additional duplex outlets', 4, 950],
                    ['Dedicated 20A circuit for aircon', 1, 4500],
                ],
            ],
            [
                'client' => 'Ramon Dela Paz', 'company' => null, 'email' => 'ramon.dp@example.com',
                'phone' => '09170001004', 'address' => '5 Acacia Lane, Taguig City', 'project' => 'Master bedroom aircon installation',
                'status' => 'ongoing', 'days_ago' => 6,
                'items' => [
                    ['subs' => [['Copper piping, per metre beyond 3m', 2, 900], ['Wall bracket', 1, 1200]], '1.5HP inverter split-type, supply and install', 1, 42000],
                ],
            ],
            [
                'client' => 'Liza Mendoza', 'company' => 'Mendoza Mini Mart', 'email' => 'liza.mendoza@example.com',
                'phone' => '09170001005', 'address' => '201 Shaw Blvd., Mandaluyong City', 'project' => 'Store CCTV system',
                'status' => 'ongoing', 'days_ago' => 4,
                'items' => [
                    ['subs' => [['HD dome camera', 4, 2800], ['Cabling and connectors', 1, 3500]], '4-channel CCTV package', 1, 9500],
                    ['Remote viewing setup', 1, 1500],
                ],
            ],
            [
                'client' => 'Teresa Navarro', 'company' => 'Navarro Dental Clinic', 'email' => 'clinic.navarro@example.com',
                'phone' => '09170001009', 'address' => '45 Katipunan Ave., Quezon City', 'project' => 'Clinic aircon cleaning',
                'status' => 'approved', 'days_ago' => 3,
                'items' => [
                    ['Split-type aircon general cleaning', 3, 1500],
                ],
            ],
            [
                'client' => 'Miguel Torres', 'company' => 'Torres Bakery', 'email' => 'torres.bakery@example.com',
                'phone' => '09170001010', 'address' => '7 Del Pilar St., San Juan City', 'project' => 'Bakery panel board upgrade',
                'status' => 'emailed', 'days_ago' => 2,
                'items' => [
                    ['subs' => [['Main breaker 100A', 1, 6500], ['Branch breakers', 8, 650]], 'Panel board replacement', 1, 8500],
                ],
            ],
            [
                'client' => 'Angela Cruz', 'company' => null, 'email' => null,
                'phone' => '09170001003', 'address' => '88 Kalayaan Rd., Quezon City', 'project' => 'Kitchen sink leak repair',
                'status' => 'pending', 'days_ago' => 1,
                'items' => [
                    ['Leak repair and P-trap replacement', 1, 1800],
                ],
            ],
            [
                'client' => 'Jose Reyes', 'company' => null, 'email' => 'jose.reyes@example.com',
                'phone' => '09170001002', 'address' => '12 Rizal Ave., Pasig City', 'project' => 'Load balancing and circuit check',
                'status' => 'draft', 'days_ago' => 0,
                'items' => [
                    ['Electrical inspection and load assessment', 1, 1500],
                ],
            ],
            [
                'client' => 'Paolo Garcia', 'company' => null, 'email' => null,
                'phone' => '09170001008', 'address' => '17 Luna St., Manila', 'project' => 'Bathroom pipe replacement',
                'status' => 'rejected', 'days_ago' => 12, 'remarks' => 'Client went with another provider.',
                'items' => [
                    ['PPR pipe replacement, per metre', 8, 450],
                    ['Shower set installation', 1, 1200],
                ],
            ],
        ];
    }
}
