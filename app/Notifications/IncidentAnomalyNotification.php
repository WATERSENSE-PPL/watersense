<?php

namespace App\Notifications;

use App\Models\Incident;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Notification about a sensor incident; subclasses choose the channels and the advice in the message. */
abstract class IncidentAnomalyNotification extends Notification
{
    use Queueable;

    public function __construct(public Incident $incident)
    {
        //
    }

    /** What the recipient should do, appended after "Parameter X di luar batas normal." */
    abstract protected function advice(): string;

    public function toArray(object $notifiable): array
    {
        return [
            'incident_id' => $this->incident->id,
            'severity' => $this->incident->severity,
            'parameter' => $this->incident->parameter,
            'value' => $this->incident->value,
            'message' => sprintf('Parameter %s di luar batas normal. %s', $this->incident->parameter, $this->advice()),
        ];
    }
}
