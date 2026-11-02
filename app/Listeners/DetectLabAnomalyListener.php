<?php

namespace App\Listeners;

use App\Events\AnomalyDetected;
use App\Events\LabDataRecorded;
use App\Services\AnomalyDetectionService;

class DetectLabAnomalyListener
{
    public function __construct(protected AnomalyDetectionService $service)
    {
    }

    public function handle(LabDataRecorded $event): void
    {
        foreach ($this->service->evaluateLab($event->labData) as $incident) {
            event(new AnomalyDetected($incident));
        }
    }
}
