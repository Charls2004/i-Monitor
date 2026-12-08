<?php

namespace Tests\Feature;

use App\Models\Maintenance;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaintenancePaymentValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_maintenance_staff_can_save_and_reuse_providers(): void
    {
        foreach (['admin', 'staff2'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->postJson(route('maintenance.service-providers.store'), [
                'category' => 'maintenance_service_provider', 'value' => '  Carmen   Corporation  ',
            ])->assertOk()->assertJsonPath('value', 'Carmen Corporation');

            $this->get(route('maintenance.index'))->assertOk()
                ->assertViewHas('serviceProviders', fn ($providers) => $providers->contains('Carmen Corporation'))
                ->assertSee(route('maintenance.service-providers.store'), false);
        }
        $this->assertDatabaseCount('vehicle_form_options', 1);
        $this->postJson(route('maintenance.service-providers.store'), ['value' => '   '])
            ->assertUnprocessable()->assertJsonValidationErrors('value');

        foreach (['staff1', 'driver', 'department_head', 'fuel_staff'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->postJson(route('maintenance.service-providers.store'), ['value' => 'Unauthorized provider'])
                ->assertForbidden();
        }
    }

    public function test_recording_payment_without_a_receipt_is_rejected(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $maintenance = $this->record();

        $this->actingAs($staff)->postJson(route('maintenance.mark-paid', $maintenance), [
            'total_cost' => 100, 'service_provider' => 'Carmen Corporation',
            'parts' => [['part_name' => 'Mirror', 'quantity' => 1, 'unit_price' => 100]],
        ])->assertUnprocessable()->assertJsonValidationErrors('receipt');

        $this->assertFalse($maintenance->fresh()->is_paid);
        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_edit_cannot_bypass_receipt_requirement_and_preserves_an_existing_receipt(): void
    {
        Storage::fake('local');
        $staff = User::factory()->create(['role' => 'staff2']);
        $maintenance = $this->record();
        $payload = [
            'description' => 'Repair complete', 'inspection_type' => 'post_inspection',
            'maintenance_date' => today()->toDateString(), 'total_cost' => 100, 'is_paid' => 1,
        ];
        $this->actingAs($staff)->putJson(route('maintenance.update', $maintenance), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('receipt');
        $this->assertFalse($maintenance->fresh()->is_paid);

        $this->put(route('maintenance.update', $maintenance), $payload + [
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 1, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertTrue($maintenance->fresh()->is_paid);
        $document = $maintenance->documents()->where('document_type', 'approved_receipt')->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);

        $this->put(route('maintenance.update', $maintenance), $payload)
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, $maintenance->documents()->where('document_type', 'approved_receipt')->count());
    }

    private function record(): Maintenance
    {
        return Maintenance::create([
            'vehicle_id' => Vehicle::factory()->create()->vehicle_id, 'description' => 'Repair',
            'maintenance_date' => today(), 'total_cost' => 0, 'is_paid' => false,
        ]);
    }
}
