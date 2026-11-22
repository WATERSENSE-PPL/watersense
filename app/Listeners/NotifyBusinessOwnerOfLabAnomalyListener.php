<?php

namespace App\Listeners;

use App\Events\LabDataRecorded;
use App\Notifications\LabDataAnomalyWarningNotification;
use App\Services\LabDataAnomalyDetectionService;

class NotifyBusinessOwnerOfLabAnomalyListener
{
    public function __construct(private LabDataAnomalyDetectionService $service)
    {
        //
    }

    public function handle(LabDataRecorded $event): void
    {
        $anomalies = $this->service->detect($event->labData);

        if ($anomalies->isEmpty()) {
            return;
        }

        $owner = $event->labData->loadMissing('business.owner')->business?->owner;

        if (! $owner) {
            return;
        }

        $anomalies->each(
            fn (array $anomaly) => $owner->notify(new LabDataAnomalyWarningNotification($event->labData, $anomaly)),
        );
    }
}
