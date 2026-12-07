<?php

namespace Tests;

use App\Models\Permission;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\User;
use App\Models\UserInfo;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Pages render without needing a Vite build or dev server
        $this->withoutVite();

        // Roles and every route permission, as on a freshly seeded install
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /**
     * A user with the given role. Passing $permissions replaces that role's permissions.
     */
    protected function userWithRole(string $role, ?array $permissions = null, array $attributes = []): User
    {
        $info = UserInfo::create(['first_name' => ucfirst($role), 'last_name' => 'Tester']);

        $user = User::create($attributes + [
            'email' => $role . '.' . uniqid() . '@example.test',
            'password' => 'password',
            'status' => 'active',
            'info_id' => $info->id,
        ]);

        $roleModel = Role::where('name', $role)->firstOrFail();
        $user->roles()->sync([$roleModel->id]);

        if ($permissions !== null) {
            $roleModel->permissions()->sync(Permission::whereIn('name', $permissions)->pluck('id'));
        }

        return $user;
    }

    protected function admin(): User
    {
        return $this->userWithRole('admin');
    }

    protected function staff(?array $permissions = null): User
    {
        return $this->userWithRole('staff', $permissions);
    }

    protected function quotation(User $owner, array $attributes = []): Quotation
    {
        return Quotation::create($attributes + [
            'quotation_number' => 'QT-TEST-' . uniqid(),
            'quotation_date' => now()->toDateString(),
            'quoted_to' => 'Test Client',
            'status' => 'approved',
            'created_by' => $owner->id,
            'total' => 0,
        ]);
    }
}
