<?php

namespace App\Services;

use App\Models\Vehicle;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class VehicleQrService
{
    public function generateFor(Vehicle $vehicle): string
    {
        if ($vehicle->qr_code_path && Storage::disk('public')->exists($vehicle->qr_code_path)) {
            Storage::disk('public')->delete($vehicle->qr_code_path);
        }

        $directory = 'qrcodes';
        Storage::disk('public')->makeDirectory($directory);

        $path = $this->pathFor($vehicle);
        $qrContent = rtrim((string) config('app.url'), '/')
            .route('vehicle.profile', $vehicle->vehicle_id, false);
        $qrCode = QrCode::size(300)->margin(2)->generate($qrContent);
        $qrCode = $this->addPlateNumberLabel($qrCode, $vehicle);

        Storage::disk('public')->put($path, $qrCode);

        $vehicle->qr_code_path = $path;
        $vehicle->save();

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
        return "qrcodes/vehicle_{$vehicle->vehicle_id}_profile_v2.svg";
    }

    private function addPlateNumberLabel(string $qrCode, Vehicle $vehicle): string
    {
        $plateNumber = trim((string) $vehicle->plate_number);
        $label = $plateNumber !== '' ? $plateNumber : 'NO PLATE NUMBER';
        $escapedLabel = htmlspecialchars($label, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $qrCode = preg_replace_callback('/<svg\b[^>]*>/', function (array $matches): string {
            $svgTag = preg_replace('/\bheight="[^"]*"/', 'height="350"', $matches[0], 1);
            $svgTag = preg_replace('/\bviewBox="[^"]*"/', 'viewBox="0 0 300 350"', $svgTag, 1);

            return str_replace('<svg ', '<svg data-vehicle-qr="plate-labeled" ', $svgTag);
        }, $qrCode, 1);

        $plateLabel = '<rect x="0" y="300" width="300" height="50" fill="#ffffff"/>'
            .'<text x="150" y="332" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" '
            .'font-size="22" font-weight="700" fill="#000000">'.$escapedLabel.'</text>';

        return str_replace('</svg>', $plateLabel.'</svg>', $qrCode);
    }
}
