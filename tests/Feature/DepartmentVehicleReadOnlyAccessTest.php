<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DriverVehicleAssignment;
use App\Models\Department;
use App\Models\FuelWithdrawalSlip;
use App\Models\Registration;
use App\Models\Insurance;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DepartmentVehicleReadOnlyAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_and_department_head_only_see_their_department_vehicles(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $hrVehicle = Vehicle::factory()->create(['plate_number' => 'HR-001', 'assigned_to' => 'HR', 'department' => 'HR', 'remarks' => 'Needs tire inspection']);
        DriverVehicleAssignment::create(['user_id' => $driver->user_id, 'vehicle_id' => $hrVehicle->vehicle_id]);
        Vehicle::factory()->create(['plate_number' => 'GSO-001', 'assigned_to' => 'GSO', 'department' => 'GSO']);

        foreach ([$driver, $head] as $user) {
            $this->actingAs($user)
                ->get(route('driver.my-vehicles'))
                ->assertOk()
                ->assertSee('HR-001')
                ->assertSee('Remarks')
                ->assertSee('Needs tire inspection')
                ->assertDontSee('GSO-001')
                ->assertSee(route('driver.my-vehicles.show', $hrVehicle), false)
                ->assertDontSee('Add Vehicle')
                ->assertDontSee('Remove from my assets');
        }
    }

    public function test_unavailable_vehicles_keep_their_labels_and_details_access_for_drivers_and_department_heads(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $repair = Vehicle::factory()->create(['plate_number' => 'REPAIR-01', 'department' => 'HR', 'remarks' => 'To Repair']);
        $unserviceable = Vehicle::factory()->create(['plate_number' => 'OUT-01', 'department' => 'HR', 'status' => 'unserviceable', 'remarks' => 'For disposal review']);
        $unserviceable->statusHistories()->create([
            'old_status' => 'serviceable', 'new_status' => 'unserviceable',
            'reason' => 'Cannot be repaired', 'details' => 'Engine damage', 'user_id' => $head->user_id,
        ]);
        $available = Vehicle::factory()->create(['plate_number' => 'READY-01', 'department' => 'HR', 'status' => 'serviceable']);

        foreach ([$repair, $unserviceable, $available] as $vehicle) {
            DriverVehicleAssignment::firstOrCreate(['user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id]);
        }

        foreach ([$head, $driver] as $viewer) {
            $this->actingAs($viewer)
            ->get(route('driver.my-vehicles'))
            ->assertOk()
            ->assertSee('REPAIR-01 - To Repair')
            ->assertSee('OUT-01 - Unserviceable')
            ->assertSee('For disposal review')
            ->assertSee('Reason: Cannot be repaired')
            ->assertSee('Engine damage')
            ->assertSee(route('driver.my-vehicles.show', $repair), false)
            ->assertSee(route('driver.my-vehicles.show', $unserviceable), false)
            ->assertSee(route('driver.my-vehicles.show', $available), false);

            foreach ([$repair, $unserviceable] as $vehicle) {
                $this->get(route('driver.my-vehicles.show', $vehicle))
                    ->assertOk()
                    ->assertSee($vehicle->plate_number)
                    ->assertDontSee(route('vehicles.edit', $vehicle), false);
            }
        }
    }

    public function test_department_vehicle_profile_is_scoped_and_does_not_expose_documents(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('documents/hr-registration.pdf', 'test document');
        Storage::disk('local')->put('documents/hr-insurance.pdf', 'private insurance image');

        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'GSO']);
        $vehicle = Vehicle::factory()->create(['plate_number' => 'HR-002', 'assigned_to' => 'HR', 'department' => 'HR']);
        DriverVehicleAssignment::create(['user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id]);
        Registration::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'or_number' => 'OR-002',
            'cr_number' => 'CR-002',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'amount' => 0,
        ]);
        foreach (['Previous Insurer' => 2025, 'Current Insurer' => 2026] as $provider => $year) {
            Insurance::create([
                'vehicle_id' => $vehicle->vehicle_id, 'provider' => $provider,
                'policy_number' => 'PRIVATE-POLICY-'.$year,
                'issue_date' => $year.'-01-01', 'expiry_date' => ($year + 1).'-01-01', 'amount' => 1200,
            ]);
        }
        $department = Department::firstOrCreate(['name' => 'HR']);
        FuelWithdrawalSlip::create([
            'slip_number' => '0099',
            'date' => '2026-11-19',
            'driver_name' => 'HR DRIVER',
            'plate_number' => 'HR-002',
            'quantity' => 25,
            'unit' => 'LITERS',
            'particulars' => 'Diesel',
            'issued_by' => 'Fuel Office',
            'status' => 'approved',
            'user_id' => $driver->user_id,
            'driver_home_department_id' => $department->department_id,
            'requesting_department_id' => $department->department_id,
        ]);
        FuelWithdrawalSlip::create([
            'slip_number' => '0100',
            'date' => '2026-11-20',
            'driver_name' => 'PENDING DRIVER',
            'plate_number' => 'HR-002',
            'quantity' => 10,
            'unit' => 'LITERS',
            'particulars' => 'XCS',
            'issued_by' => 'Fuel Office',
            'status' => 'pending_staff',
            'user_id' => $driver->user_id,
            'driver_home_department_id' => $department->department_id,
            'requesting_department_id' => $department->department_id,
        ]);
        $document = Document::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'document_type' => 'cr_document',
            'file_path' => 'documents/hr-registration.pdf',
        ]);
        $insuranceDocument = Document::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'document_type' => 'insurance_document',
            'file_path' => 'documents/hr-insurance.pdf',
        ]);

        foreach ([$driver, $head] as $departmentViewer) {
            $this->actingAs($departmentViewer)
                ->get(route('driver.my-vehicles.show', $vehicle))
                ->assertOk()
                ->assertSee('HR-002')
                ->assertSee('OR-002')
                ->assertSee('CR-002')
                ->assertSee('Insurance History')
                ->assertSee('Previous Insurer')
                ->assertSee('Current Insurer')
                ->assertSee('1,200.00')
                ->assertDontSee('PRIVATE-POLICY-2025')
                ->assertDontSee('PRIVATE-POLICY-2026')
                ->assertDontSee('View all documents')
                ->assertDontSee('Certificate of Registration (CR)')
                ->assertDontSee('Insurance Document')
                ->assertSee('Withdrawal Slip History')
                ->assertSee('HR DRIVER')
                ->assertSee('HR')
                ->assertSee('25 LITERS')
                ->assertDontSee('PENDING DRIVER')
                ->assertDontSee('#0100')
                ->assertDontSee(route('vehicles.edit', $vehicle), false);

            $this->actingAs($departmentViewer)
                ->get(route('private-documents.show', $document))
                ->assertForbidden();

            $this->actingAs($departmentViewer)
                ->get(route('private-documents.show', $insuranceDocument))
                ->assertForbidden();
        }

        $this->actingAs($otherDriver)
            ->get(route('driver.my-vehicles.show', $vehicle))
            ->assertForbidden();

        $this->actingAs($otherDriver)
            ->get(route('private-documents.show', $document))
            ->assertForbidden();
    }
}
