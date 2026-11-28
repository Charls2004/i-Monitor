<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentUserUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_editing_department_user_persists_all_changed_information(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $oldDepartment = Department::create(['name' => 'Old Office', 'is_active' => true]);
        $newDepartment = Department::create(['name' => 'New Office', 'is_active' => true]);
        $departmentHead = User::factory()->create([
            'name' => 'Original Name',
            'email' => 'original@example.test',
            'role' => 'department_head',
            'department' => $oldDepartment->name,
            'department_id' => $oldDepartment->department_id,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('department-users.update', $departmentHead), [
                'name' => 'Updated Name',
                'email' => 'updated@example.test',
                'role' => 'department_head',
                'department' => $newDepartment->name,
                'is_active' => '0',
            ])
            ->assertRedirect(route('department-users.index'))
            ->assertSessionHas('success');

        $departmentHead->refresh();
        $this->assertSame('UPDATED NAME', $departmentHead->name);
        $this->assertSame('updated@example.test', $departmentHead->email);
        $this->assertSame('New Office', $departmentHead->department);
        $this->assertSame($newDepartment->department_id, $departmentHead->department_id);
        $this->assertFalse($departmentHead->is_active);
    }

    public function test_administrator_cannot_be_deleted_from_department_head_management(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $anotherAdmin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('department-users.destroy', $anotherAdmin))
            ->assertForbidden();

        $this->assertNotNull($anotherAdmin->fresh());
    }

    public function test_user_management_displays_registration_and_maintenance_role_labels(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        User::factory()->create(['role' => 'staff1', 'name' => 'Registry User', 'is_active' => true]);
        User::factory()->create(['role' => 'staff2', 'name' => 'Workshop User', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Registration')
            ->assertSee('Maintenance')
            ->assertDontSee('Staff 1')
            ->assertDontSee('Staff 2');
    }

    public function test_role_badges_are_blue_and_department_head_role_is_combined_with_department(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        User::factory()->create(['role' => 'staff1', 'is_active' => true]);
        User::factory()->create(['role' => 'staff2', 'is_active' => true]);
        User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        User::factory()->create(['role' => 'department_head', 'department' => 'HR', 'is_active' => true]);

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertSee('maint-badge maint-badge--info">Admin', false)
            ->assertSee('maint-badge maint-badge--info">Registration', false)
            ->assertSee('maint-badge maint-badge--info">Maintenance', false)
            ->assertSee('maint-badge maint-badge--info">Fuel Staff', false);

        $this->get(route('department-users.index'))
            ->assertOk()
            ->assertSee('Role / Department')
            ->assertSee('maint-badge maint-badge--info">HR Department', false)
            ->assertSee('colspan="5"', false);
    }
}
