<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Role::updateOrCreate(
            ['name' => 'admin'],
            [
                'display_name' => 'Administrator',
                'description' => 'Has full unrestricted access to all system modules and permissions.',
            ]
        );

        Role::updateOrCreate(
            ['name' => 'staff'],
            [
                'display_name' => 'Staff',
                'description' => 'Standard user access level for day-to-day tasks.',
            ]
        );

        // Register every permission used by the routes (the same list as Permissions > Sync from routes)
        $added = Permission::syncFromRoutes();
        $this->command?->info("Permissions registered from routes: {$added} new, " . Permission::count() . ' total.');

        // Admins already bypass permission checks, but attaching everything keeps the
        // role screen accurate and keeps admin working if that bypass is ever removed.
        $admin->permissions()->sync(Permission::pluck('id'));

        // Staff starts with no permissions on purpose; grant them from the Roles screen.
    }
}
