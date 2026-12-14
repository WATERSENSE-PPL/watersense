<?php

namespace App\Notifications;

class AnomalyAlarmNotification extends IncidentAnomalyNotification
{
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    protected function advice(): string
    {
        return 'Segera lakukan penanganan insiden.';
    }
}
