<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Device;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeviceFactory extends Factory
{
    protected $model = Device::class;

    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'device_code' => $this->faker->unique()->bothify('DEVICE-###'),
            'status' => 'online',
            'last_seen_at' => now(),
        ];
    }
}
