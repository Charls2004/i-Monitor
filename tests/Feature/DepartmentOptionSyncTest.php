<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Services\DepartmentOptionDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentOptionSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_staff_added_assignee_appears_in_both_lists(): void
    {
        $staff = User::factory()->create(['role' => 'staff1']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($staff)->postJson(route('vehicles.form-options.store'), [
            'category' => 'department_name',
            'value' => 'New Office',
        ])->assertOk()->assertJsonPath('value', 'NEW OFFICE');

        $options = $this->get(route('vehicles.department-options.index'))
            ->assertOk()
            ->assertJsonPath('options.0', 'GSO')
            ->json('options');
        $this->assertContains('NEW OFFICE', $options);

        $this->actingAs($admin)->get(route('department-users.index'))
            ->assertOk()
            ->assertSee('NEW OFFICE');
        $this->get(route('vehicles.index'))
            ->assertOk()
            ->assertSee('NEW OFFICE');
    }

    public function test_department_head_option_and_vehicle_assignee_use_the_same_directory(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->postJson(route('vehicles.form-options.store'), [
            'category' => 'department_name',
            'value' => 'Policy Office',
        ])->assertOk();
        $this->postJson(route('vehicles.form-options.store'), [
            'category' => 'assigned_to',
            'value' => 'Legacy Assignee',
        ])->assertOk()->assertJsonPath('value', 'LEGACY ASSIGNEE');
        Vehicle::factory()->create(['assigned_to' => 'Field Office', 'department' => 'Field Office']);

        $options = app(DepartmentOptionDirectory::class)->all();
        $this->assertContains('POLICY OFFICE', $options);
        $this->assertContains('LEGACY ASSIGNEE', $options);
        $this->assertContains('Field Office', $options);
        $this->assertSame($options, $this->get(route('vehicles.department-options.index'))->json('options'));
        $this->get(route('department-users.index'))->assertSee('Field Office')->assertSee('POLICY OFFICE');
        $this->get(route('vehicles.index'))->assertSee('Field Office')->assertSee('POLICY OFFICE');
    }

    public function test_department_head_cannot_manage_the_shared_options(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);

        $this->actingAs($head)->get(route('vehicles.department-options.index'))->assertForbidden();
        $this->postJson(route('vehicles.form-options.store'), [
            'category' => 'department_name',
            'value' => 'Unauthorized Office',
        ])->assertForbidden();
    }
}
