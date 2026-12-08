<?php

namespace Tests\Feature;

use App\Models\DefectReport;
use App\Models\FuelWithdrawalSlip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FuelDashboardPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_panels_paginate_independently_and_requests_remain_in_combined_date_order(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'Engineering']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);
        $vehicles = Vehicle::factory()->count(12)->create(['department' => 'Engineering']);
        Vehicle::factory()->create(['department' => 'Finance']);

        for ($index = 0; $index < 12; $index++) {
            $date = now()->startOfDay()->subMinutes($index * 2);
            FuelWithdrawalSlip::create([
                'slip_number' => 'DASH-'.$index, 'date' => today(), 'charged_to' => 'Engineering',
                'driver_name' => $driver->name, 'plate_number' => 'FUEL-'.$index,
                'issued_by' => 'Fuel Office', 'user_id' => $driver->user_id,
                'driver_home_department_id' => $head->department_id,
                'requesting_department_id' => $head->department_id,
                'status' => 'pending_staff',
            ])->forceFill(['created_at' => $date])->save();
            DefectReport::create([
                'vehicle_id' => $vehicles->first()->vehicle_id, 'reported_by' => $driver->user_id,
                'department' => 'Engineering', 'description' => 'Dashboard pagination',
                'severity' => 'minor', 'defect_date' => today(), 'department_head_name' => $head->name,
                'status' => 'pending_approval',
            ])->forceFill(['created_at' => $date->copy()->subMinute()])->save();
        }

        $response = $this->actingAs($head)->get(route('fuel.dashboard', [
            'vehicles_page' => 2, 'requests_page' => 2, 'year' => 2026,
        ]))->assertOk();

        $vehiclesPage = $response->viewData('assignedVehicles');
        $this->assertSame(12, $vehiclesPage->total());
        $this->assertCount(2, $vehiclesPage);
        $this->assertSame(12, $response->viewData('serviceableAssignedVehiclesCount'));
        $requestsPage = $response->viewData('recentRequests');
        $this->assertSame(24, $requestsPage->total());
        $this->assertCount(10, $requestsPage);
        $this->assertSame('FUEL-5', $requestsPage->items()[0]['vehicle']);
        $this->assertSame('Defect request', $requestsPage->items()[1]['type']);
        $this->assertStringContainsString('requests_page=2', $vehiclesPage->url(1));
        $this->assertStringContainsString('vehicles_page=2', $requestsPage->url(3));
        $this->assertStringContainsString('year=2026', $requestsPage->url(3));

        $this->get($requestsPage->url(3))->assertOk()
            ->assertViewHas('recentRequests', fn ($page) => $page->count() === 4 && $page->total() === 24);
    }
}
