<?php

namespace App\Notifications;

use App\Models\WarningLetter;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WarningLetterNotification extends Notification
{
    use Queueable;

    public function __construct(public WarningLetter $letter)
    {
        //
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $incident = $this->letter->incident;

        return [
            'letter_id' => $this->letter->id,
            'letter_number' => $this->letter->letter_number,
            'letter_type' => $this->letter->type,
            'subject' => $this->letter->subject,
            'incident_id' => $incident->id,
            'severity' => $incident->severity,
            'parameter' => $incident->parameter,
            'value' => $incident->value,
            'message' => sprintf(
                '%s dari pengawas kawasan: %s. Buka surat untuk membaca tindak lanjut yang diminta.',
                $this->letter->typeLabel(),
                $this->letter->subject,
            ),
        ];
    }
}
