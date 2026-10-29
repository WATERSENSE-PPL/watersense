<?php

namespace App\Notifications;

use App\Models\Incident;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AnomalyAlarmNotification extends Notification
{
    use Queueable;

    public function __construct(public Incident $incident)
    {
        //
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'incident_id' => $this->incident->id,
            'severity' => $this->incident->severity,
            'parameter' => $this->incident->parameter,
            'value' => $this->incident->value,
            'message' => sprintf(
                'Parameter %s di luar batas normal. Segera lakukan penanganan insiden.',
                $this->incident->parameter,
            ),
        ];
    }
}
