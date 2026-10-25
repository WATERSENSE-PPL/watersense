<?php

namespace App\Notifications;

use App\Models\Incident;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class AnomalyWarningNotification extends Notification
{
    use Queueable;

    public function __construct(public Incident $incident)
    {
        //
    }

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'incident_id' => $this->incident->id,
            'severity' => $this->incident->severity,
            'parameter' => $this->incident->parameter,
            'value' => $this->incident->value,
            'message' => sprintf(
                'Parameter %s di luar batas normal. Lakukan tindakan pencegahan dan hubungi teknisi bila berlanjut.',
                $this->incident->parameter,
            ),
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage([
            'incident_id' => $this->incident->id,
            'severity' => $this->incident->severity,
            'parameter' => $this->incident->parameter,
            'value' => $this->incident->value,
            'message' => $this->toArray($notifiable)['message'],
        ]);
    }
}
