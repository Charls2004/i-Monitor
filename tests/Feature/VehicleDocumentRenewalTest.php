<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Insurance;
use App\Models\Registration;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehicleDocumentRenewalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Vehicle $motorcycle;
    private Vehicle $fourWheels;
    private Vehicle $floater;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->admin = User::factory()->create(['role' => 'admin']);

        $this->motorcycle = Vehicle::factory()->create([
            'plate_number' => '12345',
            'vehicle_type' => 'motorcycle',
            'status' => 'serviceable',
        ]);

        $this->fourWheels = Vehicle::factory()->create([
            'plate_number' => 'ABC-999',
            'vehicle_type' => 'four_wheels',
            'status' => 'serviceable',
        ]);

        $this->floater = Vehicle::factory()->create([
            'plate_number' => 'FLT-001',
            'vehicle_type' => 'floater',
            'specific_vehicle_type' => 'Backhoe',
            'specifications' => 'FLT-001, ENG-999',
            'status' => 'serviceable',
        ]);
    }

    public function test_registration_view_renders_category_labels_and_excludes_floaters(): void
    {
        $response = $this->actingAs($this->admin)->get(route('vehicle-documents.index', ['type' => 'registration']));

        $response->assertOk();
        $response->assertSee('12345 (motorcycle)');
        $response->assertSee('ABC-999 (four wheels)');
        $response->assertDontSee('FLT-001 (Backhoe)');
        $response->assertDontSee('FLT-001 (floater)');
        $response->assertDontSee('>Type</th>', false);
    }

    public function test_insurance_view_includes_all_vehicles_including_floaters(): void
    {
        $response = $this->actingAs($this->admin)->get(route('vehicle-documents.index', ['type' => 'insurance']));

        $response->assertOk();
        $response->assertSee('12345 (motorcycle)');
        $response->assertSee('ABC-999 (four wheels)');
        $response->assertSee('FLT-001 (Backhoe)');
        $response->assertDontSee('>Type</th>', false);
    }

    public function test_new_registration_and_insurance_save_without_amount_inputs(): void
    {
        $this->actingAs($this->admin)->post(route('vehicle-documents.registration.store'), [
            'vehicle_id' => $this->motorcycle->vehicle_id,
            'or_number' => 'OR-NO-AMOUNT',
            'cr_number' => 'CR-NO-AMOUNT',
            'issue_date' => '2026-02-01',
            'expiry_date' => '2027-02-01',
            'or_document' => UploadedFile::fake()->create('receipt.jpg', 200, 'image/jpeg'),
        ])->assertSessionHas('success');

        $this->actingAs($this->admin)->post(route('vehicle-documents.insurance.store'), [
            'vehicle_id' => $this->fourWheels->vehicle_id,
            'provider' => 'Test insurer',
            'policy_number' => 'POL-NO-AMOUNT',
            'issue_date' => '2026-02-01',
            'expiry_date' => '2027-02-01',
            'insurance_document' => UploadedFile::fake()->create('policy.jpg', 200, 'image/jpeg'),
        ])->assertSessionHas('success');

        $this->assertEquals(0.0, (float) Registration::where('or_number', 'OR-NO-AMOUNT')->firstOrFail()->amount);
        $this->assertEquals(0.0, (float) Insurance::where('policy_number', 'POL-NO-AMOUNT')->firstOrFail()->amount);
    }

    public function test_floater_records_do_not_appear_in_registration_records_table_or_badge_count(): void
    {
        // Add historical registration for floater directly to DB
        Registration::create([
            'vehicle_id' => $this->floater->vehicle_id,
            'or_number' => 'OR-FLOAT-OLD',
            'cr_number' => 'CR-FLOAT-OLD',
            'issue_date' => '2025-01-01',
            'expiry_date' => '2026-01-01',
            'amount' => 1000,
        ]);

        // Add regular motorcycle registration
        Registration::create([
            'vehicle_id' => $this->motorcycle->vehicle_id,
            'or_number' => 'OR-MOTO-1',
            'cr_number' => 'CR-MOTO-1',
            'issue_date' => '2025-01-01',
            'expiry_date' => '2026-01-01',
            'amount' => 1500,
        ]);

        $response = $this->actingAs($this->admin)->get(route('vehicle-documents.index', ['type' => 'registration']));

        $response->assertOk();
        $response->assertSee('1 registration record');
        $response->assertDontSee('2 registration records');
        $response->assertDontSee('OR-FLOAT-OLD');
        $response->assertSee('OR-MOTO-1');
    }

    public function test_renew_registration_with_or_image_only_preserves_existing_cr_image(): void
    {
        // Existing CR document for vehicle
        $crPath = 'documents/existing_cr.jpg';
        Storage::disk('local')->put($crPath, 'existing-cr-content');
        $crDoc = Document::create([
            'vehicle_id' => $this->motorcycle->vehicle_id,
            'document_type' => 'cr_document',
            'file_path' => $crPath,
        ]);

        $orImage = UploadedFile::fake()->create('or_new.jpg', 200, 'image/jpeg');

        $response = $this->actingAs($this->admin)->post(route('vehicle-documents.registration.store'), [
            'vehicle_id' => $this->motorcycle->vehicle_id,
            'or_number' => 'OR-99999',
            'cr_number' => 'CR-11111',
            'issue_date' => '2026-02-01',
            'expiry_date' => '2027-02-01',
            'amount' => 2500,
            'or_document' => $orImage,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Check new registration created
        $this->assertDatabaseHas('registrations', [
            'vehicle_id' => $this->motorcycle->vehicle_id,
            'or_number' => 'OR-99999',
            'cr_number' => 'CR-11111',
            'amount' => 2500,
        ]);

        // Check OR document uploaded
        $this->assertDatabaseHas('documents', [
            'vehicle_id' => $this->motorcycle->vehicle_id,
            'document_type' => 'or_document',
        ]);

        // Check CR document was preserved and not deleted
        $this->assertDatabaseHas('documents', [
            'document_id' => $crDoc->document_id,
            'vehicle_id' => $this->motorcycle->vehicle_id,
            'document_type' => 'cr_document',
            'file_path' => $crPath,
        ]);
        Storage::disk('local')->assertExists($crPath);

        // Check ActivityLog
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->user_id,
            'action' => 'registration_create',
        ]);
    }

    public function test_renew_registration_with_both_or_and_cr_images(): void
    {
        $orImage = UploadedFile::fake()->create('or.png', 200, 'image/png');
        $crImage = UploadedFile::fake()->create('cr.png', 200, 'image/png');

        $response = $this->actingAs($this->admin)->post(route('vehicle-documents.registration.store'), [
            'vehicle_id' => $this->fourWheels->vehicle_id,
            'or_number' => 'OR-FW-1',
            'cr_number' => 'CR-FW-1',
            'issue_date' => '2026-03-01',
            'expiry_date' => '2027-03-01',
            'amount' => 3500,
            'or_document' => $orImage,
            'cr_document' => $crImage,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('documents', [
            'vehicle_id' => $this->fourWheels->vehicle_id,
            'document_type' => 'or_document',
        ]);
        $this->assertDatabaseHas('documents', [
            'vehicle_id' => $this->fourWheels->vehicle_id,
            'document_type' => 'cr_document',
        ]);
    }

    public function test_registration_requires_or_image(): void
    {
        $response = $this->actingAs($this->admin)->post(route('vehicle-documents.registration.store'), [
            'vehicle_id' => $this->motorcycle->vehicle_id,
            'or_number' => 'OR-99999',
            'cr_number' => 'CR-11111',
            'issue_date' => '2026-02-01',
            'expiry_date' => '2027-02-01',
            'amount' => 2500,
        ]);

        $response->assertSessionHasErrors(['or_document']);
    }

    public function test_registration_rejects_pdf_and_files_over_5mb(): void
    {
        // Try uploading PDF
        $pdfFile = UploadedFile::fake()->create('document.pdf', 500, 'application/pdf');
        $responsePdf = $this->actingAs($this->admin)->post(route('vehicle-documents.registration.store'), [
            'vehicle_id' => $this->motorcycle->vehicle_id,
            'or_number' => 'OR-99999',
            'cr_number' => 'CR-11111',
            'issue_date' => '2026-02-01',
            'expiry_date' => '2027-02-01',
            'amount' => 2500,
            'or_document' => $pdfFile,
        ]);
        $responsePdf->assertSessionHasErrors(['or_document']);

        // Try uploading file > 5MB (5121 KB)
        $largeImage = UploadedFile::fake()->create('huge.jpg', 5200, 'image/jpeg');
        $responseLarge = $this->actingAs($this->admin)->post(route('vehicle-documents.registration.store'), [
            'vehicle_id' => $this->motorcycle->vehicle_id,
            'or_number' => 'OR-99999',
            'cr_number' => 'CR-11111',
            'issue_date' => '2026-02-01',
            'expiry_date' => '2027-02-01',
            'amount' => 2500,
            'or_document' => $largeImage,
        ]);
        $responseLarge->assertSessionHasErrors(['or_document']);
    }

    public function test_server_strictly_rejects_registration_for_floater(): void
    {
        $orImage = UploadedFile::fake()->create('or.jpg', 200, 'image/jpeg');

        $response = $this->actingAs($this->admin)->post(route('vehicle-documents.registration.store'), [
            'vehicle_id' => $this->floater->vehicle_id,
            'or_number' => 'OR-FAIL',
            'cr_number' => 'CR-FAIL',
            'issue_date' => '2026-02-01',
            'expiry_date' => '2027-02-01',
            'amount' => 1000,
            'or_document' => $orImage,
        ]);

        $response->assertSessionHasErrors(['vehicle_id']);
        $this->assertDatabaseMissing('registrations', [
            'or_number' => 'OR-FAIL',
        ]);
    }

    public function test_expiry_date_before_issue_date_is_rejected(): void
    {
        $orImage = UploadedFile::fake()->create('or.jpg', 200, 'image/jpeg');

        $response = $this->actingAs($this->admin)->post(route('vehicle-documents.registration.store'), [
            'vehicle_id' => $this->motorcycle->vehicle_id,
            'or_number' => 'OR-VALID',
            'cr_number' => 'CR-VALID',
            'issue_date' => '2027-01-01',
            'expiry_date' => '2026-01-01',
            'amount' => 1000,
            'or_document' => $orImage,
        ]);

        $response->assertSessionHasErrors(['expiry_date']);
    }

    public function test_renew_insurance_requires_image_and_updates_vehicle_info(): void
    {
        // First insurance
        $oldIns = Insurance::create([
            'vehicle_id' => $this->floater->vehicle_id,
            'provider' => 'Old Provider Co',
            'policy_number' => 'POL-OLD-111',
            'issue_date' => '2025-01-01',
            'expiry_date' => '2026-01-01',
            'amount' => 5000,
        ]);

        // Attempt without image -> fails
        $responseNoImage = $this->actingAs($this->admin)->post(route('vehicle-documents.insurance.store'), [
            'vehicle_id' => $this->floater->vehicle_id,
            'provider' => 'New Provider Inc',
            'policy_number' => 'POL-NEW-222',
            'issue_date' => '2026-01-02',
            'expiry_date' => '2027-01-02',
            'amount' => 6000,
        ]);
        $responseNoImage->assertSessionHasErrors(['insurance_document']);

        // Attempt with PDF -> fails
        $pdf = UploadedFile::fake()->create('policy.pdf', 300, 'application/pdf');
        $responsePdf = $this->actingAs($this->admin)->post(route('vehicle-documents.insurance.store'), [
            'vehicle_id' => $this->floater->vehicle_id,
            'provider' => 'New Provider Inc',
            'policy_number' => 'POL-NEW-222',
            'issue_date' => '2026-01-02',
            'expiry_date' => '2027-01-02',
            'amount' => 6000,
            'insurance_document' => $pdf,
        ]);
        $responsePdf->assertSessionHasErrors(['insurance_document']);

        // Valid with image
        $image = UploadedFile::fake()->create('policy.png', 200, 'image/png');
        $response = $this->actingAs($this->admin)->post(route('vehicle-documents.insurance.store'), [
            'vehicle_id' => $this->floater->vehicle_id,
            'provider' => 'New Provider Inc',
            'policy_number' => 'POL-NEW-222',
            'issue_date' => '2026-01-02',
            'expiry_date' => '2027-01-02',
            'amount' => 6000,
            'insurance_document' => $image,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Check old insurance is still in history
        $this->assertDatabaseHas('insurances', [
            'insurance_id' => $oldIns->insurance_id,
            'provider' => 'Old Provider Co',
            'policy_number' => 'POL-OLD-111',
        ]);

        // Check latestInsurance on vehicle
        $this->floater->refresh();
        $this->assertSame('New Provider Inc', $this->floater->latestInsurance->provider);
        $this->assertSame('POL-NEW-222', $this->floater->latestInsurance->policy_number);
    }

    public function test_existing_pdf_and_new_image_documents_open_correctly(): void
    {
        // Old PDF file
        $oldPdfPath = 'documents/old_legacy_cr.pdf';
        Storage::disk('local')->put($oldPdfPath, '%PDF-1.4 legacy content');
        $legacyDoc = Document::create([
            'vehicle_id' => $this->motorcycle->vehicle_id,
            'document_type' => 'cr_document',
            'file_path' => $oldPdfPath,
        ]);

        // New Image file
        $newImgPath = 'documents/new_receipt.png';
        Storage::disk('local')->put($newImgPath, 'png-image-bytes');
        $newDoc = Document::create([
            'vehicle_id' => $this->motorcycle->vehicle_id,
            'document_type' => 'or_document',
            'file_path' => $newImgPath,
        ]);

        // Both open via private-documents.show route
        $responsePdf = $this->actingAs($this->admin)->get(route('private-documents.show', $legacyDoc));
        $responsePdf->assertOk();
        $this->assertSame('%PDF-1.4 legacy content', $responsePdf->streamedContent());

        $responseImg = $this->actingAs($this->admin)->get(route('private-documents.show', $newDoc));
        $responseImg->assertOk();
        $this->assertSame('png-image-bytes', $responseImg->streamedContent());
    }
}
