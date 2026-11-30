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
        $period = $this->letter->reportPeriod();

        $data = [
            'letter_id' => $this->letter->id,
            'letter_number' => $this->letter->letter_number,
            'letter_type' => $this->letter->type,
            'subject' => $this->letter->subject,
            'period' => $period?->key(),
            'message' => sprintf(
                '%s dari pengawas kawasan%s: %s. Buka surat untuk membaca tindak lanjut yang diminta.',
                $this->letter->typeLabel(),
                $period ? ' atas laporan '.$period->label() : '',
                $this->letter->subject,
            ),
        ];

        // Surat per kejadian merujuk satu insiden, jadi rinciannya tetap disertakan.
        if ($period === null && ($incident = $this->letter->incident)) {
            $data += [
                'incident_id' => $incident->id,
                'severity' => $incident->severity,
                'parameter' => $incident->parameter,
                'value' => $incident->value,
            ];
        }

        return $data;
    }
}
