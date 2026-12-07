<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Device;
use App\Enums\InstallationPoint;
use App\Models\Tank;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeviceFactory extends Factory
{
    protected $model = Device::class;

    public function configure(): static
    {
        return $this->afterCreating(function (Device $device) {
            if ($device->tank_id || ! $device->installation_point) {
                return;
            }

            $point = $device->installation_point instanceof InstallationPoint
                ? $device->installation_point
                : InstallationPoint::from($device->installation_point);

            $device->update(['tank_id' => Tank::forPoint($device->business_id, $point)->id]);
        });
    }

    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'installation_point' => InstallationPoint::Outlet,
            'device_code' => $this->faker->unique()->bothify('DEVICE-###'),
            'status' => 'online',
            'last_seen_at' => now(),
        ];
    }
}
