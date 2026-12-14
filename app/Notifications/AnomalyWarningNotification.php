<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\BroadcastMessage;

class AnomalyWarningNotification extends IncidentAnomalyNotification
{
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    protected function advice(): string
    {
        return 'Lakukan tindakan pencegahan dan hubungi teknisi bila berlanjut.';
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
