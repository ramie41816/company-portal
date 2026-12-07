<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Models\UserInfo;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Creates the first administrator from ADMIN_EMAIL / ADMIN_PASSWORD in .env.
     * Outside production it falls back to local development defaults; in production
     * a password must be set explicitly.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@example.com');
        $password = env('ADMIN_PASSWORD');

        if (empty($password)) {
            if (app()->environment('production')) {
                throw new RuntimeException('Set ADMIN_PASSWORD in .env before seeding in production.');
            }

            $password = 'password123';
        }

        $user = User::withTrashed()->where('email', $email)->first();

        if ($user) {
            // Never overwrite an existing admin's password or profile on re-seed
            $user->restore();
            $this->command?->info("Admin user {$email} already exists; password left unchanged.");
        } else {
            $info = UserInfo::create([
                'first_name' => env('ADMIN_FIRST_NAME', 'Admin'),
                'last_name' => env('ADMIN_LAST_NAME', 'User'),
            ]);

            $user = User::create([
                'email' => $email,
                'password' => $password, // hashed by the User model's 'hashed' cast
                'status' => 'active',
                'info_id' => $info->id,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            $this->command?->info("Admin user {$email} created.");
        }

        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $user->roles()->syncWithoutDetaching([$adminRole->id]);
    }
}
