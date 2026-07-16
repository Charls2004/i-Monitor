<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Support\QrCodePngGenerator;
use Illuminate\Support\Facades\Storage;

class VehicleQrService
{
    public function generateFor(Vehicle $vehicle): string
    {
        if ($vehicle->qr_code_path && Storage::disk('public')->exists($vehicle->qr_code_path)) {
            Storage::disk('public')->delete($vehicle->qr_code_path);
        }

        $directory = 'qrcodes';
        Storage::disk('public')->makeDirectory($directory);

        $path = "{$directory}/vehicle_{$vehicle->vehicle_id}.svg";
        $qrContent = route('vehicle.profile', $vehicle->vehicle_id);
        $qrCode = \SimpleSoftwareIO\QrCode\Facades\QrCode::size(300)->margin(2)->generate($qrContent);

        Storage::disk('public')->put($path, $qrCode);

        $vehicle->qr_code_path = $path;
        $vehicle->save();

        return $path;
    }

    public function ensureFor(Vehicle $vehicle): string
    {
        if (
            $vehicle->qr_code_path
            && str_ends_with($vehicle->qr_code_path, '.svg')
            && Storage::disk('public')->exists($vehicle->qr_code_path)
        ) {
            return $vehicle->qr_code_path;
        }

        return $this->generateFor($vehicle);
    }
}
