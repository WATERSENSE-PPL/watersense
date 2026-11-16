<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Device;
use App\Models\MaintenanceLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MaintenanceLogFactory extends Factory
{
    protected $model = MaintenanceLog::class;

    public function definition(): array
    {
        return [
            'device_id' => Device::factory(),
            'incident_id' => null,
            'recorded_by' => User::factory()->state(['role' => Role::TeknisiOperasional]),
            'performed_at' => now()->toDateString(),
            'action' => 'Ganti probe pH dan kalibrasi ulang',
            'details' => 'Probe lama berkarat, diganti baru lalu dikalibrasi dengan larutan buffer.',
            'result' => MaintenanceLog::RESULT_COMPLETED,
        ];
    }
}
