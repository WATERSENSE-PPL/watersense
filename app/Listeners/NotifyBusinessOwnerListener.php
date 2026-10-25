<?php

namespace App\Listeners;

use App\Events\AnomalyDetected;
use App\Notifications\AnomalyWarningNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyBusinessOwnerListener implements ShouldQueue
{
    public function handle(AnomalyDetected $event): void
    {
        $owner = $event->incident->business?->owner;

        if (! $owner) {
            return;
        }

        $owner->notify(new AnomalyWarningNotification($event->incident));
    }
}
