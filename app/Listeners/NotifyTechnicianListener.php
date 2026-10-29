<?php

namespace App\Listeners;

use App\Enums\Role;
use App\Events\AnomalyDetected;
use App\Models\User;
use App\Notifications\AnomalyAlarmNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyTechnicianListener implements ShouldQueue
{
    public function handle(AnomalyDetected $event): void
    {
        User::query()
            ->where('role', Role::TeknisiOperasional)
            ->get()
            ->each(fn (User $teknisi) => $teknisi->notify(new AnomalyAlarmNotification($event->incident)));
    }
}
