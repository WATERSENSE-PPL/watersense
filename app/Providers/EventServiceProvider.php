<?php

namespace App\Providers;

use App\Events\AnomalyDetected;
use App\Events\SensorDataReceived;
use App\Listeners\DetectAnomalyListener;
use App\Listeners\NotifyBusinessOwnerListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        SensorDataReceived::class => [
            DetectAnomalyListener::class,
        ],
        AnomalyDetected::class => [
            NotifyBusinessOwnerListener::class,
        ],
    ];
}
