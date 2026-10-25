<?php

namespace App\Events;

use App\Models\SensorData;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SensorDataReceived
{
    use Dispatchable, SerializesModels;

    public function __construct(public SensorData $sensorData)
    {
        //
    }
}
