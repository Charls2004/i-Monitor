<?php

namespace Tests\Feature;

use App\Models\DefectReport;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffDefectRequestListTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_queue_sorts_by_reference_number_and_hides_declined_history(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $alpha = User::factory()->create(['name' => 'Alpha Driver']);
        $zulu = User::factory()->create(['name' => 'Zulu Driver']);
        $firstVehicle = Vehicle::factory()->create(['plate_number' => 'FLEET-2']);
        $lastVehicle = Vehicle::factory()->create(['plate_number' => 'FLEET-10']);

        $first = $this->report($zulu, $lastVehicle, [
            'defect_date' => '2026-11-18',
            'severity' => 'moderate',
        ]);
        $second = $this->report($alpha, $firstVehicle, [
            'defect_date' => '2026-11-12',
            'severity' => 'critical',
        ]);
        $firstDeclined = $this->report($zulu, $lastVehicle, [
            'status' => 'rejected',
            'defect_date' => '2026-11-18',
            'severity' => 'moderate',
        ]);
        $secondDeclined = $this->report($alpha, $firstVehicle, [
            'status' => 'rejected',
            'defect_date' => '2026-11-12',
            'severity' => 'critical',
        ]);

        $this->actingAs($staff)
            ->get(route('maintenance.defect-requests'))
            ->assertOk()
            ->assertSee('data-live-search-results="#defectRequestResults"', false)
            ->assertSee('Reference no. (low to high)')
            ->assertViewHas('sort', 'oldest')
            ->assertSeeInOrder([$first->ref_number, $second->ref_number])
            ->assertDontSee('Declined History')
            ->assertDontSee($firstDeclined->ref_number)
            ->assertDontSee($secondDeclined->ref_number);

        foreach (['newest', 'severity_high', 'driver', 'vehicle'] as $sort) {
            $this->get(route('maintenance.defect-requests', ['sort' => $sort]))
                ->assertOk()
                ->assertViewHas('sort', $sort)
                ->assertViewHas('activeRequests', fn ($reports) => $reports->modelKeys() === [$second->getKey(), $first->getKey()])
                ->assertViewHas('declinedRequests', fn ($reports) => $reports->modelKeys() === [$secondDeclined->getKey(), $firstDeclined->getKey()]);
        }

        $this->get(route('maintenance.defect-requests', ['sort' => 'severity_low']))
            ->assertOk()
            ->assertViewHas('activeRequests', fn ($reports) => $reports->modelKeys() === [$first->getKey(), $second->getKey()]);

        $this->get(route('maintenance.defect-requests', ['sort' => 'unsupported']))
            ->assertOk()
            ->assertViewHas('sort', 'oldest');
    }

    public function test_admin_queue_searches_active_requests_without_showing_declined_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $driver = User::factory()->create(['name' => 'Sample Driver']);
        $otherDriver = User::factory()->create(['name' => 'Other Driver']);
        $vehicle = Vehicle::factory()->create(['plate_number' => '']);
        $vehicle->update(['serial_number' => 'SERIAL-DEMO-17']);
        $otherVehicle = Vehicle::factory()->create();
        $active = $this->report($driver, $vehicle, ['description' => 'Brake inspection']);
        $declined = $this->report($driver, $vehicle, ['status' => 'rejected']);
        $declined->items()->create([
            'quantity' => 1,
            'unit' => 'set',
            'particulars' => 'Brake pads',
            'remarks' => 'Replace',
        ]);
        $other = $this->report($otherDriver, $otherVehicle);
        $this->report($driver, $vehicle, ['status' => 'pending_approval']);

        $this->actingAs($admin);
        foreach (['sample driver', 'SN: SERIAL-DEMO-17', 'brake'] as $term) {
            $this->get(route('maintenance.defect-requests', ['search' => $term, 'sort' => 'vehicle']))
                ->assertOk()
                ->assertViewHas('activeRequests', fn ($reports) => $reports->modelKeys() === [$active->getKey()])
                ->assertViewHas('declinedRequests', fn ($reports) => $reports->modelKeys() === [$declined->getKey()])
                ->assertDontSee($declined->ref_number)
                ->assertDontSee($other->ref_number);
        }

        $this->get(route('maintenance.defect-requests', ['search' => strtolower($declined->ref_number)]))
            ->assertOk()
            ->assertViewHas('declinedRequests', fn ($reports) => $reports->modelKeys() === [$declined->getKey()])
            ->assertSee('No active requests match your search.');

        $this->get(route('maintenance.defect-requests', ['search' => 'unmatched request']))
            ->assertOk()
            ->assertSee('No active requests match your search.')
            ->assertDontSee('No declined requests match your search.');
    }

    private function report(User $driver, Vehicle $vehicle, array $overrides = []): DefectReport
    {
        return DefectReport::create(array_replace([
            'vehicle_id' => $vehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'status' => 'awaiting_signature',
            'severity' => 'moderate',
            'description' => 'Sample defect',
            'defect_date' => '2026-11-12',
        ], $overrides));
    }
}
