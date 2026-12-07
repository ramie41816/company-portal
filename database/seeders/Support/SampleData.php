<?php

namespace Database\Seeders\Support;

use Faker\Factory;
use Faker\Generator;

/**
 * Shared helpers for the sample-data seeders: a seeded Faker (so every run produces the same
 * names) and a catalogue of realistic job lines with price ranges.
 */
class SampleData
{
    /** Active records each list should have: 25 = three pages at 10 per page. */
    public const ACTIVE_TARGET = 25;

    /** Archived (soft-deleted) records: 12 = two pages on the Archives screens. */
    public const ARCHIVED_TARGET = 12;

    private static ?Generator $faker = null;

    public static function faker(): Generator
    {
        if (! self::$faker) {
            self::$faker = Factory::create('en_PH');
            self::$faker->seed(2026);
        }

        return self::$faker;
    }

    /**
     * Random job lines: 1-3 main items, some with sub-items.
     * Returns the flat list the schedule form posts (sub-items carry 'is_sub' => '1').
     */
    public static function lineItems(): array
    {
        $faker = self::faker();
        $items = [];

        foreach ($faker->randomElements(self::catalogue(), $faker->numberBetween(1, 3)) as [$description, $min, $max, $subs]) {
            $items[] = [
                'description' => $description,
                'quantity' => $faker->numberBetween(1, 4),
                'unit_price' => $faker->numberBetween($min / 50, $max / 50) * 50,
            ];

            foreach ($subs as [$subDescription, $subMin, $subMax]) {
                if ($faker->boolean(60)) {
                    $items[] = [
                        'description' => $subDescription,
                        'quantity' => $faker->numberBetween(1, 6),
                        'unit_price' => $faker->numberBetween($subMin / 50, $subMax / 50) * 50,
                        'is_sub' => '1',
                    ];
                }
            }
        }

        return $items;
    }

    public static function serviceType(): string
    {
        return self::faker()->randomElement(array_column(self::catalogue(), 0));
    }

    public static function phone(): string
    {
        return '0917' . self::faker()->numerify('#######');
    }

    /** [description, min price, max price, [sub-items]] */
    private static function catalogue(): array
    {
        return [
            ['Split-type aircon general cleaning', 1200, 1800, [['Filter replacement', 250, 450], ['Freon top-up', 900, 1500]]],
            ['Window-type aircon cleaning', 800, 1200, [['Capacitor replacement', 600, 1200]]],
            ['Ceiling-mounted aircon cleaning', 1800, 2500, [['Drain line flushing', 200, 400]]],
            ['Aircon supply and installation', 28000, 48000, [['Copper piping per metre', 700, 1000], ['Wall bracket', 900, 1500]]],
            ['Electrical troubleshooting', 800, 1500, []],
            ['Outlet and switch installation', 450, 950, [['Wiring per metre', 80, 150]]],
            ['Panel board upgrade', 7000, 12000, [['Branch breaker', 500, 800]]],
            ['LED lighting installation', 350, 600, []],
            ['Leak repair', 1200, 2500, [['P-trap replacement', 400, 800]]],
            ['Water pump servicing', 2000, 3500, [['Pressure switch replacement', 900, 1600]]],
            ['Pipe replacement per metre', 350, 600, []],
            ['CCTV camera installation', 2500, 4000, [['Cabling and connectors', 1500, 4000]]],
            ['DVR setup and remote viewing', 1200, 2000, []],
            ['Generator preventive maintenance', 3500, 6000, [['Oil and filter change', 1500, 2500]]],
        ];
    }
}
