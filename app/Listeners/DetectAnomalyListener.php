<?php

namespace App\Listeners;

use App\Events\AnomalyDetected;
use App\Events\SensorDataReceived;
use App\Services\AnomalyDetectionService;
use Illuminate\Contracts\Queue\ShouldQueue;

class DetectAnomalyListener implements ShouldQueue
{
    public function __construct(protected AnomalyDetectionService $service)
    {
        //
    }

    public function handle(SensorDataReceived $event): void
    {
        foreach ($this->service->evaluate($event->sensorData) as $incident) {
            event(new AnomalyDetected($incident));
        }
    }
}
