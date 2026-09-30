<?php

namespace Database\Factories;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'file_no' => fake()->unique()->numerify('FN-#####'),
            'plate_number' => strtoupper(fake()->unique()->bothify('???-####')),
            'vehicle_type' => 'four_wheels',
            'classification_model' => fake()->words(2, true),
            'assigned_to' => 'GSO Carmen',
            'department' => 'GSO Carmen',
            'status' => 'serviceable',
        ];
    }
}
