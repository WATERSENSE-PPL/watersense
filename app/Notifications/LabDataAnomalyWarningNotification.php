<?php

namespace App\Notifications;

use App\Models\LabData;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class LabDataAnomalyWarningNotification extends Notification
{
    use Queueable;

    /**
     * @param  array{parameter: string, value: float, threshold: float}  $anomaly
     */
    public function __construct(public LabData $labData, public array $anomaly)
    {
        //
    }

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        $jenisLimbah = $this->labData->waste_type === 'raw' ? 'kotor' : 'olahan';
        $namaParameter = match ($this->anomaly['parameter']) {
            'ph' => 'pH',
            'bod' => 'BOD',
            'cod' => 'COD',
            'tss' => 'TSS',
            'oil_grease' => 'minyak dan lemak',
            default => strtoupper($this->anomaly['parameter']),
        };

        return [
            'source' => 'lab_data',
            'lab_data_id' => $this->labData->id,
            'waste_type' => $this->labData->waste_type,
            'sampled_at' => $this->labData->sampled_at?->toDateString(),
            'severity' => 'warning',
            'parameter' => $this->anomaly['parameter'],
            'value' => $this->anomaly['value'],
            'threshold' => $this->anomaly['threshold'],
            'message' => sprintf(
                'Hasil lab limbah %s tanggal %s menunjukkan %s sebesar %s, berada di luar baku mutu %s. Lakukan tindakan pencegahan.',
                $jenisLimbah,
                $this->labData->sampled_at?->format('d-m-Y') ?? 'tidak diketahui',
                $namaParameter,
                $this->anomaly['value'],
                $this->anomaly['threshold'],
            ),
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
