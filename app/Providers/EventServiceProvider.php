<?php

namespace App\Providers;

use App\Events\AnomalyDetected;
use App\Events\LabDataRecorded;
use App\Events\SensorDataReceived;
use App\Listeners\DetectAnomalyListener;
use App\Listeners\NotifyBusinessOwnerListener;
use App\Listeners\NotifyBusinessOwnerOfLabAnomalyListener;
use App\Listeners\NotifyTechnicianListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        LabDataRecorded::class => [
            NotifyBusinessOwnerOfLabAnomalyListener::class,
        ],
        SensorDataReceived::class => [
            DetectAnomalyListener::class,
        ],
        AnomalyDetected::class => [
            NotifyBusinessOwnerListener::class,
            NotifyTechnicianListener::class,
        ],
    ];
}
