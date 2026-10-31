<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivateDocumentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_when_opening_a_private_document(): void
    {
        [$document] = $this->privateRegistrationDocument();

        $this->get(route('private-documents.show', $document))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_unauthorized_user_gets_forbidden(): void
    {
        [$document] = $this->privateRegistrationDocument();
        $driver = User::factory()->create(['role' => 'driver']);

        $this->actingAs($driver)
            ->get(route('private-documents.show', $document))
            ->assertForbidden();
    }

    public function test_authorized_registration_staff_can_view_the_private_file(): void
    {
        [$document, $contents] = $this->privateRegistrationDocument();
        $staff = User::factory()->create(['role' => 'staff1']);

        $response = $this->actingAs($staff)
            ->get(route('private-documents.show', $document));

        $response->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
        $this->assertSame($contents, $response->streamedContent());
    }

    public function test_former_public_document_url_returns_not_found(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('documents/legacy.pdf', 'legacy-sensitive-file');

        $this->get('/storage/documents/legacy.pdf')->assertNotFound();
    }

    public function test_vehicle_image_and_qr_code_remain_public(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('vehicles/vehicle.jpg', 'vehicle-image');
        Storage::disk('public')->put('qrcodes/vehicle.svg', '<svg></svg>');

        $image = $this->get('/storage/vehicles/vehicle.jpg');
        $image->assertOk();
        $this->assertSame('vehicle-image', $image->streamedContent());

        $qr = $this->get('/storage/qrcodes/vehicle.svg');
        $qr->assertOk();
        $this->assertSame('<svg></svg>', $qr->streamedContent());
    }

    /** @return array{Document, string} */
    private function privateRegistrationDocument(): array
    {
        Storage::fake('local');
        $contents = 'private-registration-document';
        $path = 'documents/registration.pdf';
        Storage::disk('local')->put($path, $contents);

        $vehicle = Vehicle::factory()->create();
        $document = Document::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'document_type' => 'or_document',
            'file_path' => $path,
        ]);

        return [$document, $contents];
    }
}
