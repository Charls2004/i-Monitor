<?php

namespace App\Support;

class FuelServiceCategories
{
    public const PATROL_CAR = 'Patrol Car';

    public const RESCUE_VAN = 'Rescue Van';

    public const FIRE_TRUCK = 'Fire Truck';

    public const PORLON = 'Porlon';

    public const BURIAL_SERVICES = 'Burial Services';

    public const LGU_VEHICLE_SERVICES = 'LGU Vehicle Services';

    public const MACHINERY = 'Machinery';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::PATROL_CAR,
            self::RESCUE_VAN,
            self::FIRE_TRUCK,
            self::PORLON,
            self::BURIAL_SERVICES,
            self::LGU_VEHICLE_SERVICES,
            self::MACHINERY,
        ];
    }

    public static function isValid(?string $category): bool
    {
        return $category !== null && in_array($category, self::all(), true);
    }

    public static function validationRule(): string
    {
        return 'in:' . implode(',', self::all());
    }
}
