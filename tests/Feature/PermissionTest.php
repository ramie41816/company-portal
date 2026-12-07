<?php

namespace Tests\Feature;

use Tests\TestCase;

class PermissionTest extends TestCase
{
    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/quotations/list')->assertRedirect(route('login'));
    }

    public function test_staff_without_the_permission_get_a_403(): void
    {
        // users.view is not one of the staff defaults
        $this->actingAs($this->staff())
            ->get('/users/list')
            ->assertForbidden();
    }

    public function test_admins_bypass_permission_checks(): void
    {
        $this->actingAs($this->admin())
            ->get('/users/list')
            ->assertOk();
    }

    public function test_removing_a_permission_from_the_role_blocks_the_page(): void
    {
        $staff = $this->staff(['schedules.view']);

        $this->actingAs($staff)->get('/schedules/list')->assertOk();
        $this->actingAs($staff)->get('/quotations/list')->assertForbidden();
    }

    public function test_staff_only_see_their_own_quotations(): void
    {
        $staff = $this->staff();
        $other = $this->staff();

        $mine = $this->quotation($staff, ['quoted_to' => 'Mine Client']);
        $theirs = $this->quotation($other, ['quoted_to' => 'Theirs Client']);

        $this->actingAs($staff)->get('/quotations/list')
            ->assertOk()
            ->assertSee('Mine Client')
            ->assertDontSee('Theirs Client');

        $this->actingAs($staff)->get("/quotations/{$mine->id}")->assertOk();
        $this->actingAs($staff)->get("/quotations/{$theirs->id}")->assertForbidden();
    }

    public function test_full_access_comes_from_the_role_not_the_user_id(): void
    {
        // The first account created gets id 1, but as staff it has no admin rights
        $first = $this->staff();
        $this->assertSame(1, $first->id);

        $this->assertFalse($first->isSuperAdmin());
        $this->actingAs($first)->get('/users/list')->assertForbidden();
    }

    public function test_the_admin_role_cannot_be_edited_or_deleted(): void
    {
        $this->actingAs($this->admin());
        $adminRole = \App\Models\Role::where('name', 'admin')->first();

        $this->put("/roles/{$adminRole->id}", ['display_name' => 'Renamed', 'permissions' => []])
            ->assertRedirect(route('roles.index'));
        $this->delete("/roles/{$adminRole->id}");

        $this->assertSame('Administrator', $adminRole->fresh()?->display_name);
    }

    public function test_the_users_list_filters_by_role(): void
    {
        $admin = $this->admin();
        $staff = $this->staff();
        $otherAdmin = $this->admin();

        $this->actingAs($admin)->get('/users/list?role=staff')
            ->assertOk()
            ->assertSee($staff->email)
            ->assertDontSee($otherAdmin->email);
    }
}
