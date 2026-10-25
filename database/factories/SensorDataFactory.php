<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\SensorData;
use Illuminate\Database\Eloquent\Factories\Factory;

class SensorDataFactory extends Factory
{
    protected $model = SensorData::class;

    public function definition(): array
    {
        return [
            'device_id' => Device::factory(),
            'ph' => 7.2,
            'turbidity' => 12.5,
            'tds' => 850,
            'temperature' => 28.5,
            'quality_status' => 'green',
            'recorded_at' => now(),
        ];
    }
}
