<?php

namespace Database\Seeders;

use App\Models\Quotation;
use App\Models\Schedule;
use App\Models\User;
use App\Services\ScheduleService;
use Database\Seeders\Support\SampleData;
use Illuminate\Database\Seeder;

/**
 * Sample schedules around the current date, so the dashboard calendar has something to show.
 * Ongoing and completed quotations from QuotationSeeder get a matching schedule built from their items;
 * the rest are standalone jobs. Everything goes through ScheduleService, like the real forms,
 * so totals, numbers and status history are created the same way. Skipped when schedules exist.
 */
class ScheduleSeeder extends Seeder
{
    private const CREW = [
        ['name' => 'Ben Aquino', 'role_in_schedule' => 'Lead Technician'],
        ['name' => 'Mark Lim', 'role_in_schedule' => 'Technician'],
        ['name' => 'Joel Ramos', 'role_in_schedule' => 'Helper'],
    ];

    public function run(ScheduleService $schedules): void
    {
        $admin = User::admins()->orderBy('id')->firstOrFail();
        // ScheduleService records the signed-in user as creator and in the status history
        auth()->setUser($admin);
        $preparedBy = $admin->userInfo?->full_name ?: $admin->email;

        if (Schedule::withTrashed()->exists()) {
            $this->command?->warn('Schedules already exist; hand-written sample schedules skipped.');
        } else {
            $this->seedExamples($schedules, $preparedBy);
        }

        $this->topUp($schedules, $preparedBy);

        auth()->forgetUser();

        $this->command?->info('Schedules: ' . Schedule::count() . ' active, ' . Schedule::onlyTrashed()->count() . ' archived');
    }

    /**
     * Generated standalone schedules from 45 days ago to 30 days ahead, so the list, archives
     * and calendar all have plenty to show. Status follows the date.
     */
    private function topUp(ScheduleService $schedules, string $preparedBy): void
    {
        $faker = SampleData::faker();

        $create = function () use ($schedules, $faker, $preparedBy) {
            $offset = $faker->numberBetween(-45, 30);
            $date = now()->addDays($offset)->setTime($faker->randomElement([8, 9, 10, 13, 14]), 0);
            $status = match (true) {
                $offset < 0 => $faker->randomElement(['completed', 'completed', 'completed', 'cancelled']),
                $offset === 0 => 'ongoing',
                default => 'scheduled',
            };
            $client = $faker->name();

            return $schedules->create([
                'scheduled_to' => $client,
                'client_company' => $faker->boolean(40) ? $faker->lastName() . ' ' . $faker->randomElement(['Trading', 'Enterprises', 'Store']) : null,
                'client_address' => $faker->streetAddress() . ', ' . $faker->city(),
                'client_phone' => SampleData::phone(),
                'contact_email' => $faker->boolean(70) ? $faker->unique()->safeEmail() : null,
                'attention' => $client,
                'prepared_by' => $preparedBy,
                'reference_project' => SampleData::serviceType(),
                'schedule_date' => $date,
                'start_date' => $date,
                'end_date' => $date->copy()->addHours($faker->numberBetween(2, 8)),
                'status' => $status,
                'remarks' => $status === 'cancelled' ? 'Cancelled by the client.' : null,
                'items' => SampleData::lineItems(),
                'personnel' => $status === 'cancelled' ? [] : $this->crew(
                    $faker->randomElements(self::CREW, $faker->numberBetween(1, 3)),
                    $status === 'completed'
                ),
                'expenses' => $status === 'cancelled' ? [] : [
                    ['expense_type' => 'Fuel', 'amount' => $faker->numberBetween(6, 16) * 50],
                ],
            ]);
        };

        while (Schedule::count() < SampleData::ACTIVE_TARGET) {
            $create();
        }

        while (Schedule::onlyTrashed()->count() < SampleData::ARCHIVED_TARGET) {
            $create()->delete();
        }
    }

    private function seedExamples(ScheduleService $schedules, string $preparedBy): void
    {
        $crew = self::CREW;

        // 1. Schedules for quotations that are already in progress or done
        $offsets = ['completed' => [-30, -18], 'ongoing' => [0, 1]];

        foreach (['completed', 'ongoing'] as $status) {
            $quotations = Quotation::with('items')->where('status', $status)->orderBy('id')->get();

            foreach ($quotations as $i => $quotation) {
                $date = now()->addDays($offsets[$status][$i] ?? 0)->setTime(9, 0);

                $schedules->create([
                    'quotation_id' => $quotation->id,
                    'scheduled_to' => $quotation->quoted_to,
                    'client_company' => $quotation->client_company,
                    'client_address' => $quotation->client_address,
                    'client_phone' => $quotation->client_phone,
                    'contact_email' => $quotation->contact_email,
                    'attention' => $quotation->attention,
                    'prepared_by' => $preparedBy,
                    'reference_project' => $quotation->reference_project,
                    'schedule_date' => $date,
                    'start_date' => $date,
                    'end_date' => $date->copy()->setTime(17, 0),
                    'status' => $status,
                    'remarks' => $status === 'completed' ? 'Job completed and accepted by the client.' : null,
                    'other_info' => $quotation->other_info,
                    'items' => $this->itemsFromQuotation($quotation),
                    'personnel' => $this->crew($crew, $status === 'completed'),
                    'expenses' => [
                        ['expense_type' => 'Fuel', 'amount' => 650],
                        ['expense_type' => 'Supplies', 'amount' => 1200, 'notes' => 'Cleaning chemicals and consumables'],
                    ],
                ]);
            }
        }

        // 2. Standalone jobs (walk-in or phone bookings without a quotation)
        $standalone = [
            ['client' => 'Ana Lopez', 'address' => '14 Mango St., Paranaque City', 'phone' => '09170002001', 'project' => 'Aircon cleaning (2 units)', 'days' => 2, 'status' => 'scheduled', 'items' => [['Split-type aircon general cleaning', 2, 1500]]],
            ['client' => 'Rico Santiago', 'address' => '61 Pioneer St., Mandaluyong City', 'phone' => '09170002002', 'project' => 'Ceiling light installation', 'days' => 4, 'status' => 'scheduled', 'items' => [['LED panel light installation', 6, 450]]],
            ['client' => 'Diana Flores', 'address' => '3 Orchid St., Las Pinas City', 'phone' => '09170002003', 'project' => 'Water pump servicing', 'days' => 9, 'status' => 'scheduled', 'items' => [['Water pump check-up and repair', 1, 2500]]],
            ['client' => 'Victor Ramos', 'address' => '27 Aurora Blvd., Quezon City', 'phone' => '09170002004', 'project' => 'Aircon troubleshooting', 'days' => -5, 'status' => 'cancelled', 'items' => [['Diagnostic visit', 1, 800]], 'remarks' => 'Client rescheduled indefinitely.'],
        ];

        foreach ($standalone as $job) {
            $date = now()->addDays($job['days'])->setTime(10, 0);

            $schedules->create([
                'scheduled_to' => $job['client'],
                'client_address' => $job['address'],
                'client_phone' => $job['phone'],
                'prepared_by' => $preparedBy,
                'reference_project' => $job['project'],
                'schedule_date' => $date,
                'start_date' => $date,
                'end_date' => $date->copy()->addHours(3),
                'status' => $job['status'],
                'remarks' => $job['remarks'] ?? null,
                'items' => array_map(fn ($i) => ['description' => $i[0], 'quantity' => $i[1], 'unit_price' => $i[2]], $job['items']),
                'personnel' => $job['status'] === 'cancelled' ? [] : $this->crew(array_slice($crew, 0, 2), false),
                'expenses' => $job['status'] === 'cancelled' ? [] : [['expense_type' => 'Fuel', 'amount' => 400]],
            ]);
        }
    }

    /**
     * Quotation items in the flat order the schedule form posts: each main item followed by its sub-items.
     */
    private function itemsFromQuotation(Quotation $quotation): array
    {
        $items = [];
        $mains = $quotation->items->whereNull('parent_id');

        foreach ($mains as $main) {
            $items[] = ['description' => $main->description, 'quantity' => $main->quantity, 'unit_price' => $main->unit_price];

            foreach ($quotation->items->where('parent_id', $main->id) as $sub) {
                $items[] = ['description' => $sub->description, 'quantity' => $sub->quantity, 'unit_price' => $sub->unit_price, 'is_sub' => '1'];
            }
        }

        return $items;
    }

    private function crew(array $members, bool $paid): array
    {
        $rates = ['Lead Technician' => 1500, 'Technician' => 1100, 'Helper' => 750];

        return array_map(fn ($m) => $m + [
            'payment' => $rates[$m['role_in_schedule']] ?? 800,
            'is_paid' => $paid ? '1' : null,
        ], $members);
    }
}
