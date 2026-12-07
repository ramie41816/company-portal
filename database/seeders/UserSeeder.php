<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Models\UserInfo;
use Database\Seeders\Support\SampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Sample staff accounts so the Users list and Archived Users span several pages.
 * The signed-in user is hidden from the Users list, so the target counts exclude
 * the first admin. Every sample account signs in with the same demo password.
 */
class UserSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'password123';

    public function run(): void
    {
        $faker = SampleData::faker();
        $staff = Role::where('name', 'staff')->firstOrFail();
        $admin = Role::where('name', 'admin')->firstOrFail();
        $firstAdminId = User::admins()->orderBy('id')->value('id');

        // Hash once: the 'hashed' cast leaves an already-hashed value alone
        $password = Hash::make(self::DEMO_PASSWORD);

        $create = function () use ($faker, $staff, $admin, $password) {
            return DB::transaction(function () use ($faker, $staff, $admin, $password) {
                $gender = $faker->randomElement(['male', 'female']);
                $first = $faker->firstName($gender);
                // Stored capitalised, matching the user form's options (Male, Female, Other)
                $genderLabel = ucfirst($gender);
                $last = $faker->lastName();
                $joined = now()->subDays($faker->numberBetween(1, 365))->setTime($faker->numberBetween(8, 17), $faker->numberBetween(0, 59));

                $base = Str::lower(Str::ascii("{$first}.{$last}"));
                $base = preg_replace('/[^a-z.]/', '', $base);
                $email = "{$base}@example.com";
                for ($n = 2; User::withTrashed()->where('email', $email)->exists(); $n++) {
                    $email = "{$base}{$n}@example.com";
                }

                $info = UserInfo::create([
                    'first_name' => $first,
                    'middle_name' => $faker->boolean(60) ? $faker->lastName() : null,
                    'last_name' => $last,
                    'gender' => $genderLabel,
                    'birthday' => $faker->dateTimeBetween('-55 years', '-21 years')->format('Y-m-d'),
                ]);

                // One in ten sample accounts is a second administrator
                $isAdmin = $faker->boolean(10);

                $user = User::create([
                    'email' => $email,
                    'password' => $password,
                    'status' => $faker->boolean(80) ? 'active' : 'inactive',
                    'info_id' => $info->id,
                ]);

                $user->forceFill([
                    'email_verified_at' => $joined,
                    'created_at' => $joined,
                    'updated_at' => $joined,
                ])->saveQuietly();

                $user->roles()->sync([$isAdmin ? $admin->id : $staff->id]);

                return $user;
            });
        };

        $others = fn () => User::where('id', '!=', $firstAdminId);

        while ($others()->count() < SampleData::ACTIVE_TARGET) {
            $create();
        }

        while (User::onlyTrashed()->count() < SampleData::ARCHIVED_TARGET) {
            $create()->delete();
        }

        $this->command?->info('Users: ' . User::count() . ' active (including the first admin), ' . User::onlyTrashed()->count() . ' archived. Sample accounts use the password "' . self::DEMO_PASSWORD . '".');
    }
}
