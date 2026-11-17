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

    public function test_unlinking_dual_role_clears_department_and_department_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $department = Department::firstOrCreate(['name' => 'GSO'], ['is_active' => true]);
        $dualRole = User::factory()->create([
            'role' => 'admin',
            'secondary_role' => 'department_head',
            'department' => $department->name,
            'department_id' => $department->department_id,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('department-users.destroy', $dualRole))
            ->assertRedirect()
            ->assertSessionHas('success');

        $dualRole->refresh();
        $this->assertNull($dualRole->secondary_role);
        $this->assertNull($dualRole->department);
        $this->assertNull($dualRole->department_id);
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
}
