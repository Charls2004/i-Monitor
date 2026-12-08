<?php

namespace Tests\Feature;

use App\Models\Insurance;
use App\Models\Document;
use App\Models\FuelRecord;
use App\Models\Registration;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehicleControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $staff1User;
    private User $staff2User;
    private Vehicle $serviceableVehicle;
    private Vehicle $unserviceableVehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->staff1User = User::create([
            'name' => 'Staff 1 User',
            'email' => 'staff1@test.com',
            'password' => bcrypt('password'),
            'role' => 'staff1',
        ]);

        $this->staff2User = User::create([
            'name' => 'Staff 2 User',
            'email' => 'staff2@test.com',
            'password' => bcrypt('password'),
            'role' => 'staff2', // staff2 has no access to vehicles index/archive
        ]);

        $this->serviceableVehicle = Vehicle::create([
            'file_no' => 'FILE-ACTIVE-001',
            'plate_number' => 'ABC-123',
            'vehicle_type' => 'four_wheels',
            'classification_model' => 'Active SUV',
            'assigned_to' => 'GSO Carmen',
            'status' => 'serviceable',
        ]);

        $this->unserviceableVehicle = Vehicle::create([
            'file_no' => 'FILE-ARCHIVE-001',
            'plate_number' => 'XYZ-789',
            'vehicle_type' => 'four_wheels',
            'classification_model' => 'Archived Truck',
            'assigned_to' => 'GSO Patag',
            'status' => 'unserviceable',
        ]);
    }

    public function test_unauthorized_user_cannot_access_vehicles_index_or_archived()
    {
        // Guests cannot access
        $this->get(route('vehicles.index'))->assertRedirect(route('login'));
        $this->get(route('vehicles.archived'))->assertRedirect(route('login'));

        // Staff2 (different role group) cannot access (returns 403)
        $this->actingAs($this->staff2User)->get(route('vehicles.index'))->assertStatus(403);
        $this->actingAs($this->staff2User)->get(route('vehicles.archived'))->assertStatus(403);
    }

    public function test_expired_document_filters_use_each_vehicles_latest_record(): void
    {
        Registration::create([
            'vehicle_id' => $this->serviceableVehicle->vehicle_id,
            'or_number' => 'OR-EXPIRED',
            'cr_number' => 'CR-EXPIRED',
            'issue_date' => today()->subYear(),
            'expiry_date' => today()->subDay(),
            'amount' => 0,
        ]);

        $insuranceExpiredVehicle = Vehicle::create([
            'file_no' => 'FILE-INS-EXPIRED',
            'plate_number' => 'INS-EXPIRED',
            'vehicle_type' => 'four_wheels',
            'classification_model' => 'Insurance Expired Vehicle',
            'assigned_to' => 'GSO Carmen',
            'status' => 'serviceable',
        ]);
        Insurance::create([
            'vehicle_id' => $insuranceExpiredVehicle->vehicle_id,
            'provider' => 'Expired Provider',
            'policy_number' => 'POL-EXPIRED',
            'issue_date' => today()->subYear(),
            'expiry_date' => today()->subDay(),
            'amount' => 0,
        ]);

        $renewedVehicle = Vehicle::create([
            'file_no' => 'FILE-RENEWED',
            'plate_number' => 'RENEWED-001',
            'vehicle_type' => 'four_wheels',
            'classification_model' => 'Renewed Vehicle',
            'assigned_to' => 'GSO Carmen',
            'status' => 'serviceable',
        ]);
        Registration::create([
            'vehicle_id' => $renewedVehicle->vehicle_id,
            'or_number' => 'OR-OLD',
            'cr_number' => 'CR-OLD',
            'issue_date' => today()->subYears(2),
            'expiry_date' => today()->subYear(),
            'amount' => 0,
        ]);
        Registration::create([
            'vehicle_id' => $renewedVehicle->vehicle_id,
            'or_number' => 'OR-RENEWED',
            'cr_number' => 'CR-RENEWED',
            'issue_date' => today(),
            'expiry_date' => today()->addYear(),
            'amount' => 0,
        ]);

        $this->actingAs($this->adminUser)
            ->get(route('vehicles.index', ['document_status' => 'expired_registration']))
            ->assertOk()
            ->assertViewHas('documentStatusFilter', 'expired_registration')
            ->assertSee('ABC-123')
            ->assertDontSee('RENEWED-001');

        $this->get(route('vehicles.index', ['document_status' => 'expired_insurance']))
            ->assertOk()
            ->assertViewHas('documentStatusFilter', 'expired_insurance')
            ->assertSee('INS-EXPIRED')
            ->assertDontSee('ABC-123');
    }

    public function test_motorcycles_and_four_wheel_vehicles_without_insurance_are_flagged(): void
    {
        Vehicle::create([
            'file_no' => 'FILE-MOTORCYCLE-001',
            'plate_number' => 'MOTO-001',
            'vehicle_type' => 'motorcycle',
            'classification_model' => 'Demo Motorcycle',
            'assigned_to' => 'GSO Carmen',
            'status' => 'serviceable',
        ]);

        Vehicle::create([
            'file_no' => 'FILE-FLOATER-001',
            'plate_number' => null,
            'vehicle_type' => 'floater',
            'classification_model' => 'Demo Floater',
            'assigned_to' => 'GSO Carmen',
            'status' => 'serviceable',
        ]);

        $active = $this->actingAs($this->adminUser)->get(route('vehicles.index'));
        $active->assertOk();
        $this->assertSame(2, substr_count($active->getContent(), '>No Insurance</span>'));
        $this->assertSame(2, substr_count($active->getContent(), '<tr class="vehicle-directory-row--no-insurance transition-colors">'));

        $archived = $this->get(route('vehicles.archived'));
        $archived->assertOk();
        $this->assertSame(1, substr_count($archived->getContent(), '>No Insurance</span>'));
        $this->assertSame(1, substr_count($archived->getContent(), '<tr class="vehicle-directory-row--no-insurance transition-colors">'));
    }

    public function test_vehicle_form_options_added_by_staff_are_available_to_admin(): void
    {
        $url = route('vehicles.form-options.store');

        $this->actingAs($this->staff2User)->postJson($url, [
            'category' => 'specific_vehicle_type', 'value' => 'Mini Bus',
        ])->assertForbidden();

        $this->actingAs($this->staff1User)->postJson($url, [
            'category' => 'specific_vehicle_type', 'value' => '  Mini   Bus  ',
        ])->assertOk()->assertJsonPath('value', 'Mini Bus');

        $this->actingAs($this->adminUser)->get(route('vehicles.index'))
            ->assertOk()
            ->assertViewHas('vehicleFormOptions', fn (array $options) => in_array('Mini Bus', $options['specific_vehicle_type'], true));

        $this->postJson($url, [
            'category' => 'specific_vehicle_type', 'value' => 'Mini Bus',
        ])->assertOk();
        $this->assertDatabaseCount('vehicle_form_options', 1);
    }

    public function test_assigned_to_and_department_head_forms_share_added_values(): void
    {
        $url = route('vehicles.form-options.store');

        $this->actingAs($this->staff1User)->postJson($url, [
            'category' => 'department_name', 'value' => 'Municipal Planning',
        ])->assertOk();

        $this->actingAs($this->adminUser)->get(route('department-users.index'))
            ->assertOk()
            ->assertViewHas('departments', fn (array $departments) => in_array('MUNICIPAL PLANNING', $departments, true));

        $this->postJson($url, [
            'category' => 'department_name', 'value' => 'Mayor Office',
        ])->assertOk();

        $this->actingAs($this->staff1User)->get(route('vehicles.index'))
            ->assertOk()
            ->assertViewHas('vehicleFormOptions', fn (array $options) =>
                in_array('MUNICIPAL PLANNING', $options['assigned_to'], true)
                && in_array('MAYOR OFFICE', $options['assigned_to'], true));
    }

    public function test_all_authenticated_users_can_open_qr_profiles_but_only_registration_roles_download_qr_codes(): void
    {
        $profile = route('vehicle.profile', $this->serviceableVehicle);
        $qrDownload = route('vehicle.qr.download', $this->serviceableVehicle);

        $this->get($profile)->assertRedirect(route('login'));
        $this->get($qrDownload)->assertRedirect(route('login'));

        $this->actingAs($this->staff2User)->get($profile)->assertOk();
        $this->actingAs($this->staff2User)->get($qrDownload)->assertForbidden();
    }

    public function test_vehicle_profile_shows_latest_registration_and_insurance_dates(): void
    {
        Registration::create([
            'vehicle_id' => $this->serviceableVehicle->vehicle_id,
            'or_number' => 'OR-DATES',
            'cr_number' => 'CR-DATES',
            'issue_date' => '2026-01-10',
            'expiry_date' => '2027-01-10',
            'amount' => 0,
        ]);
        Insurance::create([
            'vehicle_id' => $this->serviceableVehicle->vehicle_id,
            'provider' => 'Insurer',
            'policy_number' => 'POLICY-DATES',
            'issue_date' => '2026-02-15',
            'expiry_date' => '2027-02-15',
            'amount' => 0,
        ]);

        $this->actingAs($this->adminUser)->get(route('vehicle.profile', $this->serviceableVehicle))
            ->assertOk()
            ->assertSee('Registration Date:')
            ->assertSee('Jan 10, 2026')
            ->assertSee('Registration Due:')
            ->assertSee('Jan 10, 2027')
            ->assertSee('Insurance Date:')
            ->assertSee('Feb 15, 2026')
            ->assertSee('Insurance Due:')
            ->assertSee('Feb 15, 2027');
    }

    public function test_qr_profile_shows_fuel_history_to_other_roles_without_vehicle_documents(): void
    {
        Document::create([
            'vehicle_id' => $this->serviceableVehicle->vehicle_id,
            'document_type' => 'cr_document',
            'file_path' => 'documents/private-registration.pdf',
        ]);
        FuelRecord::create([
            'user_id' => $this->adminUser->user_id,
            'vehicle_id' => $this->serviceableVehicle->vehicle_id,
            'record_year' => 2026,
            'record_month' => 11,
            'transaction_date' => '2026-11-20',
            'liters' => 25,
            'expense_amount' => 1500,
            'approval_status' => 'approved',
        ]);

        foreach (['staff2', 'fuel_staff', 'driver', 'department_head'] as $role) {
            $user = User::create([
                'name' => 'QR Viewer '.$role,
                'email' => 'qr-'.$role.'@test.com',
                'password' => bcrypt('password'),
                'role' => $role,
            ]);

            $this->actingAs($user)->get(route('vehicle.profile', $this->serviceableVehicle))
                ->assertOk()
                ->assertSee('Fuel Transaction History')
                ->assertSee('1,500.00')
                ->assertDontSee('View all documents')
                ->assertDontSee('private-registration.pdf');
            $this->get(route('scanner.index'))->assertOk();
        }
    }

    public function test_incomplete_filter_uses_saved_vehicle_fields_and_documents(): void
    {
        $complete = Vehicle::create([
            'file_no' => 'COMPLETE-001',
            'plate_number' => 'COMPLETE-PLATE',
            'vehicle_type' => 'four_wheels',
            'specific_vehicle_type' => 'SUV',
            'classification_model' => 'Complete SUV',
            'assigned_to' => 'GSO',
            'engine_number' => 'ENGINE-COMPLETE',
            'chassis_number' => 'CHASSIS-COMPLETE',
            'color' => 'White',
            'image_path' => 'vehicles/complete.jpg',
            'status' => 'serviceable',
        ]);
        Registration::create([
            'vehicle_id' => $complete->vehicle_id,
            'or_number' => 'OR-COMPLETE',
            'cr_number' => 'CR-COMPLETE',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'amount' => 0,
        ]);
        Insurance::create([
            'vehicle_id' => $complete->vehicle_id,
            'provider' => 'Test Insurer',
            'policy_number' => 'POLICY-COMPLETE',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'amount' => 0,
        ]);
        foreach (['or_document', 'cr_document', 'insurance_document'] as $type) {
            Document::create(['vehicle_id' => $complete->vehicle_id, 'document_type' => $type, 'file_path' => 'documents/'.$type.'.pdf']);
        }

        $this->actingAs($this->staff1User)->get(route('vehicles.index', ['incomplete_only' => 1]))
            ->assertOk()
            ->assertSee('ABC-123')
            ->assertDontSee('COMPLETE-PLATE');

        $this->get(route('vehicle.profile', $this->serviceableVehicle))
            ->assertOk()
            ->assertSee('Missing required information:')
            ->assertSee('Engine number');
    }

    public function test_download_replaces_an_existing_svg_with_a_printable_png(): void
    {
        $disk = Storage::fake('public');
        $oldPath = 'qrcodes/legacy.svg';
        $disk->put($oldPath, '<svg></svg>');
        $this->serviceableVehicle->update(['qr_code_path' => $oldPath]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('vehicle.qr.download', [$this->serviceableVehicle, 'format' => 'png']))
            ->assertOk()
            ->assertDownload('ABC-123-qr.png')
            ->assertHeader('Content-Type', 'image/png');

        [$width, $height, $format] = getimagesizefromstring($response->streamedContent());
        $this->assertSame(IMAGETYPE_PNG, $format);
        $this->assertGreaterThanOrEqual(550, $width);
        $this->assertGreaterThan($width, $height);
        $disk->assertExists($this->serviceableVehicle->refresh()->qr_code_path);
    }

    public function test_qr_preview_and_jpeg_pdf_downloads(): void
    {
        Storage::fake('public');

        $this->actingAs($this->adminUser)->get(route('vehicles.index'))
            ->assertOk()
            ->assertSee('data-vehicle-qr-open', false)
            ->assertSee('Download JPEG')
            ->assertSee('Download PDF');

        $this->get(route('vehicle.profile', $this->serviceableVehicle))
            ->assertOk()
            ->assertSee('data-vehicle-qr-open', false)
            ->assertSee('<details class="vehicle-profile__qr-download-dropdown">', false)
            ->assertSee('>JPEG</a>', false)
            ->assertSee('format=png')
            ->assertSee('format=pdf');

        $this->get(route('vehicles.archived'))
            ->assertOk()
            ->assertSee('data-vehicle-qr-open', false);

        $jpeg = $this->get(route('vehicle.qr.download', $this->serviceableVehicle))
            ->assertOk()
            ->assertDownload('ABC-123-qr.jpg')
            ->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($jpeg->getContent())[2]);

        $pdf = $this->get(route('vehicle.qr.download', [$this->serviceableVehicle, 'format' => 'pdf']))
            ->assertOk()
            ->assertDownload('ABC-123-qr.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_or_cr_numbers_are_visible_to_all_roles_but_insurance_is_registration_only(): void
    {
        Registration::create([
            'vehicle_id' => $this->serviceableVehicle->vehicle_id,
            'or_number' => 'OR-PRIVATE-123',
            'cr_number' => 'CR-PRIVATE-456',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'amount' => 0,
        ]);
        Insurance::create([
            'vehicle_id' => $this->serviceableVehicle->vehicle_id,
            'provider' => 'Test Insurer',
            'policy_number' => 'POLICY-PRIVATE-789',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'amount' => 0,
        ]);

        foreach ([$this->adminUser, $this->staff1User] as $user) {
            $this->actingAs($user)->get(route('vehicle.profile', $this->serviceableVehicle))
                ->assertOk()
                ->assertSee('OR-PRIVATE-123')
                ->assertSee('CR-PRIVATE-456')
                ->assertSee('POLICY-PRIVATE-789');
        }

        foreach (['staff2', 'fuel_staff', 'driver', 'department_head'] as $role) {
            $user = User::create([
                'name' => 'Department Viewer '.$role,
                'email' => 'registration-view-'.$role.'@test.com',
                'password' => bcrypt('password'),
                'role' => $role,
                'department' => 'GSO Carmen',
            ]);

            $response = $this->actingAs($user)->get(route('vehicle.profile', $this->serviceableVehicle))
                ->assertOk()
                ->assertSee('OR-PRIVATE-123')
                ->assertSee('CR-PRIVATE-456')
                ->assertDontSee('POLICY-PRIVATE-789')
                ->assertDontSee('View all documents');

            if (in_array($role, ['driver', 'department_head'], true)) {
                $response->assertSee('Test Insurer')->assertSee('Insurance History');
            } else {
                $response->assertDontSee('Test Insurer')->assertDontSee('Insurance History');
            }
        }
    }

    public function test_authorized_user_can_access_vehicles_index_and_sees_only_active_vehicles()
    {
        $response = $this->actingAs($this->staff1User)->get(route('vehicles.index'));

        $response->assertStatus(200);
        $response->assertSee('File No.');
        $response->assertSee('FILE-ACTIVE-001');
        $response->assertSee('ABC-123'); // Active vehicle
        $response->assertDontSee('XYZ-789'); // Archived vehicle
        $response->assertSee('data-file-action="remove"', false);
        $response->assertSee('data-file-target="vehicle_image"', false);
        $response->assertSee('Download Vehicle List');
        $response->assertSee(route('reports.export', [
            'type' => 'vehicle',
            'period' => 'all',
            'category' => 'all',
            'sort' => 'file_no',
        ]));
    }

    public function test_authorized_user_can_access_vehicles_archived_and_sees_only_archived_vehicles()
    {
        $response = $this->actingAs($this->staff1User)->get(route('vehicles.archived'));

        $response->assertStatus(200);
        $response->assertSee('File No.');
        $response->assertSee('FILE-ARCHIVE-001');
        $response->assertSee('XYZ-789'); // Archived vehicle
        $response->assertDontSee('ABC-123'); // Active vehicle
    }

    public function test_scanner_page_has_direct_camera_controls_and_image_fallback(): void
    {
        $this->actingAs($this->staff1User)
            ->get(route('scanner.index'))
            ->assertOk()
            ->assertSee('id="startScannerBtn"', false)
            ->assertSee('id="stopScannerBtn"', false)
            ->assertSee('id="qrImageInput"', false)
            ->assertSee('Html5Qrcode.getCameras', false)
            ->assertSee('navigator.mediaDevices?.getUserMedia', false)
            ->assertSee('window.location.origin + scannedUrl.pathname', false);
    }

    public function test_searching_and_filtering_on_vehicles_archived()
    {
        // Search matching archived vehicle
        $response = $this->actingAs($this->adminUser)
            ->get(route('vehicles.archived', ['search' => 'XYZ-789']));
        $response->assertStatus(200);
        $response->assertSee('XYZ-789');

        // Search not matching archived vehicle
        $response = $this->actingAs($this->adminUser)
            ->get(route('vehicles.archived', ['search' => 'ABC-123']));
        $response->assertStatus(200);
        $response->assertDontSee('XYZ-789');
    }

    public function test_vehicle_lists_can_be_searched_by_file_number()
    {
        $this->actingAs($this->adminUser)
            ->get(route('vehicles.index', ['search' => 'FILE-ACTIVE-001']))
            ->assertOk()
            ->assertSee('ABC-123');

        $this->actingAs($this->adminUser)
            ->get(route('vehicles.archived', ['search' => 'FILE-ARCHIVE-001']))
            ->assertOk()
            ->assertSee('XYZ-789');
    }

    public function test_vehicle_list_can_be_sorted_naturally_by_file_number()
    {
        foreach ([
            ['file_no' => 'NAT-10', 'plate_number' => 'NAT-010'],
            ['file_no' => 'NAT-2', 'plate_number' => 'NAT-002'],
        ] as $vehicle) {
            Vehicle::create($vehicle + [
                'vehicle_type' => 'motorcycle',
                'classification_model' => 'Natural Sort Test',
                'assigned_to' => 'GSO Carmen',
                'status' => 'serviceable',
            ]);
        }

        $this->actingAs($this->adminUser)
            ->get(route('vehicles.index', ['sort' => 'file_no']))
            ->assertOk()
            ->assertSeeInOrder(['NAT-2', 'NAT-10']);
    }

    public function test_vehicle_with_operational_history_cannot_be_deleted(): void
    {
        Registration::create([
            'vehicle_id' => $this->serviceableVehicle->vehicle_id,
            'or_number' => 'OR-HISTORY-001',
            'cr_number' => 'CR-HISTORY-001',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'amount' => 1000,
        ]);

        $this->actingAs($this->adminUser)
            ->delete(route('vehicles.destroy', $this->serviceableVehicle))
            ->assertSessionHas('error', 'This vehicle cannot be deleted because it has transaction, maintenance, or status history. Mark it unserviceable instead.');

        $this->assertDatabaseHas('vehicles', [
            'vehicle_id' => $this->serviceableVehicle->vehicle_id,
        ]);
        $this->assertDatabaseHas('registrations', [
            'vehicle_id' => $this->serviceableVehicle->vehicle_id,
            'or_number' => 'OR-HISTORY-001',
        ]);
    }

    public function test_vehicle_without_operational_history_can_be_deleted(): void
    {
        $vehicleId = $this->serviceableVehicle->vehicle_id;

        $this->actingAs($this->adminUser)
            ->delete(route('vehicles.destroy', $this->serviceableVehicle))
            ->assertSessionHas('success', 'Vehicle deleted.');

        $this->assertDatabaseMissing('vehicles', ['vehicle_id' => $vehicleId]);
    }

    public function test_active_vehicle_list_has_numbered_pagination(): void
    {
        foreach (range(2, 12) as $number) {
            Vehicle::create([
                'file_no' => sprintf('PAGE-%03d', $number),
                'plate_number' => sprintf('PG-%03d', $number),
                'vehicle_type' => 'motorcycle',
                'classification_model' => 'Pagination Test',
                'assigned_to' => 'GSO Carmen',
                'status' => 'serviceable',
            ]);
        }

        $firstPage = $this->actingAs($this->adminUser)->get(route('vehicles.index', [
            'sort' => 'file_no',
            'vehicle_type_filter' => 'motorcycle',
        ]));

        $firstPage->assertOk()
            ->assertSee('Vehicle list pagination')
            ->assertSee('Showing 1 to 10 of 11 vehicles')
            ->assertSee('Next')
            ->assertSee('page=2', false);

        $this->actingAs($this->adminUser)->get(route('vehicles.index', [
            'sort' => 'file_no',
            'vehicle_type_filter' => 'motorcycle',
            'page' => 2,
        ]))->assertOk()->assertSee('Previous');
    }
}
