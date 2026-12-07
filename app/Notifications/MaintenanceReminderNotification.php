<?php

namespace App\Notifications;

use App\Models\Maintenance;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/** WAT-21: pengingat jadwal perawatan bak untuk Teknisi Operasional. */
class MaintenanceReminderNotification extends Notification
{
    use Queueable;

    public function __construct(public Maintenance $maintenance, public Carbon $dueAt)
    {
        //
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $tank = $this->maintenance->tank;

        return [
            'maintenance_id' => $this->maintenance->id,
            'title' => $this->maintenance->title,
            'tank' => $tank?->name,
            'business' => $tank?->business?->name,
            'due_at' => $this->dueAt->toIso8601String(),
            'message' => sprintf(
                '%s di %s dijadwalkan %s. Siapkan pekerjaan agar tidak terlewat.',
                $this->maintenance->title,
                $tank?->business?->name ?? 'usaha terkait',
                $this->dueAt->translatedFormat('d M Y, H:i'),
            ),
        ];
    }
}
