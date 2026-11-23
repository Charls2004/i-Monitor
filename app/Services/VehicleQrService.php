<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Support\QrCodePngGenerator;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class VehicleQrService
{
    public function generateFor(Vehicle $vehicle): string
    {
        $disk = Storage::disk('public');
        $previousPath = $vehicle->qr_code_path;

        $path = $this->pathFor($vehicle);
        $qrContent = rtrim((string) config('app.url'), '/')
            .route('vehicle.profile', $vehicle->vehicle_id, false);
        $plateNumber = trim((string) $vehicle->plate_number);
        $label = $plateNumber !== '' ? $plateNumber : 'NO PLATE NUMBER';
        $qrCode = QrCodePngGenerator::generate($qrContent, size: 600, margin: 4, label: $label);

        if (! $disk->put($path, $qrCode)) {
            throw new RuntimeException('Unable to save the vehicle QR code.');
        }

        $vehicle->qr_code_path = $path;
        $vehicle->save();

        if ($previousPath && $previousPath !== $path) {
            $disk->delete($previousPath);
        }

        return $path;
    }

    public function ensureFor(Vehicle $vehicle): string
    {
        if (
            $vehicle->qr_code_path === $this->pathFor($vehicle)
            && Storage::disk('public')->exists($vehicle->qr_code_path)
        ) {
            return $vehicle->qr_code_path;
        }

        return $this->generateFor($vehicle);
    }

    private function pathFor(Vehicle $vehicle): string
    {
        return "qrcodes/vehicle_{$vehicle->vehicle_id}_profile_v3.png";
    }
}
