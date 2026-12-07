<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Tests\TestCase;

class SeederTest extends TestCase
{
    public function test_admin_role_gets_every_permission_and_staff_gets_the_defaults(): void
    {
        $this->assertSame(Permission::count(), Role::where('name', 'admin')->first()->permissions()->count());

        $staff = Role::where('name', 'staff')->first()->permissions()->pluck('name');
        $this->assertContains('quotations.add', $staff);
        $this->assertNotContains('quotations.delete', $staff);
        $this->assertNotContains('users.view', $staff);
    }

    public function test_reseeding_keeps_permissions_changed_on_the_roles_screen(): void
    {
        $staff = Role::where('name', 'staff')->first();
        $staff->permissions()->sync(Permission::where('name', 'schedules.view')->pluck('id'));

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertSame(['schedules.view'], $staff->permissions()->pluck('name')->all());
    }

    public function test_the_first_admin_is_created_once_and_never_overwritten(): void
    {
        $this->seed(AdminUserSeeder::class);

        $admin = User::admins()->sole();
        $hash = $admin->password;

        $this->seed(AdminUserSeeder::class);

        $this->assertSame(1, User::admins()->count());
        $this->assertSame($hash, $admin->fresh()->password);
    }
}
