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

        $staff = Role::updateOrCreate(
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

        // Staff gets a day-to-day starting set, but only while the role has no permissions,
        // so re-seeding never undoes changes made later on the Roles screen.
        if ($staff->permissions()->doesntExist()) {
            $staff->permissions()->sync(Permission::whereIn('name', self::STAFF_DEFAULTS)->pluck('id'));
            $this->command?->info('Staff role given ' . $staff->permissions()->count() . ' default permissions.');
        }
    }

    /**
     * Create, view, update and document work; no deleting and no user, role, permission
     * or template management. Non-admins still only see their own quotations and schedules.
     */
    private const STAFF_DEFAULTS = [
        'portal.view',
        'quotations.view', 'quotations.add', 'quotations.update',
        'quotations.generate.pdf', 'quotations.send.email',
        'schedules.view', 'schedules.add', 'schedules.update',
        'schedules.coc.generate.pdf', 'schedules.report.generate.pdf', 'schedules.coc.send.email',
    ];
}
