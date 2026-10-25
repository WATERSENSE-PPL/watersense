<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Device;
use App\Models\Incident;
use Illuminate\Database\Eloquent\Factories\Factory;

class IncidentFactory extends Factory
{
    protected $model = Incident::class;

    public function definition(): array
    {
        return [
            'device_id' => Device::factory(),
            'business_id' => fn (array $attributes) => Device::find($attributes['device_id'])?->business_id ?? Business::factory(),
            'sensor_data_id' => null,
            'parameter' => 'ph',
            'value' => 4.5,
            'threshold' => 6.0,
            'severity' => 'warning',
            'status' => 'open',
        ];
    }
}
