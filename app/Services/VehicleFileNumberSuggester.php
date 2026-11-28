<?php

namespace App\Services;

use App\Models\Vehicle;

class VehicleFileNumberSuggester
{
    public function latestFileNo(): ?string
    {
        return Vehicle::query()
            ->orderByDesc('created_at')
            ->orderByDesc('vehicle_id')
            ->value('file_no');
    }

    public function nextFromLatest(): ?string
    {
        $lastFileNo = $this->latestFileNo();

        return $lastFileNo === null ? null : $this->nextAvailableAfter($lastFileNo);
    }

    public function nextAvailableAfter(string $fileNo): ?string
    {
        if (! preg_match('/^(.*?)([0-9]+)$/s', $fileNo, $matches)) {
            return null;
        }

        $prefix = $matches[1];
        $digits = $matches[2];

        do {
            $digits = $this->incrementDigits($digits);
            $candidate = $prefix.$digits;
            if (strlen($candidate) > 255) {
                return null;
            }
        } while (Vehicle::query()->where('file_no', $candidate)->exists());

        return $candidate;
    }

    private function incrementDigits(string $digits): string
    {
        $carry = 1;
        for ($index = strlen($digits) - 1; $index >= 0 && $carry; $index--) {
            $value = (int) $digits[$index] + $carry;
            $digits[$index] = (string) ($value % 10);
            $carry = intdiv($value, 10);
        }

        return $carry ? '1'.$digits : $digits;
    }
}
