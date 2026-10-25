<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Device;
use App\Models\LabData;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LabDataFactory extends Factory
{
    protected $model = LabData::class;

    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'device_id' => Device::factory(),
            'input_by' => User::factory(),
            'waste_type' => 'raw',
            'process_stage' => 'pembentukan',
            'sampled_at' => now()->toDateString(),
            'lab_name' => 'Lab Rutin',
            'ph' => 7.1,
            'bod' => 150,
            'cod' => 320,
            'tss' => 55,
            'oil_grease' => 20,
            'notes' => 'Sample valid',
        ];
    }
}
