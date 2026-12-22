<?php

namespace App\Notifications;

use App\Models\Maintenance;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/** Pengingat jadwal perawatan/perbaikan untuk Teknisi Operasional. */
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
        $this->maintenance->loadMissing(['tank.business', 'device.business']);

        $isRepair = $this->maintenance->type === Maintenance::TYPE_REPAIR;
        $device = $this->maintenance->device;
        $tank = $this->maintenance->tank;
        $businessName = $tank?->business?->name
            ?? $device?->business?->name
            ?? 'usaha terkait';
        $location = $tank?->name ?? $device?->device_code ?? 'perangkat terkait';
        $title = $this->maintenance->title ?: ($isRepair ? 'Perbaikan perangkat' : 'Perawatan bak');

        $message = $isRepair
            ? sprintf(
                '%s (%s) di %s dijadwalkan %s. Siapkan pekerjaan perbaikan agar tidak terlewat.',
                $title,
                $location,
                $businessName,
                $this->dueAt->translatedFormat('d M Y, H:i'),
            )
            : sprintf(
                '%s di %s dijadwalkan %s. Siapkan pekerjaan agar tidak terlewat.',
                $title,
                $businessName,
                $this->dueAt->translatedFormat('d M Y, H:i'),
            );

        return [
            'maintenance_id' => $this->maintenance->id,
            'maintenance_type' => $this->maintenance->type,
            'approval_status' => $this->maintenance->approval_status,
            'status' => $this->maintenance->status,
            'stage_label' => $this->maintenance->repairStageLabel(),
            'title' => $title,
            'tank' => $tank?->name,
            'device_code' => $device?->device_code,
            'business' => $businessName,
            'due_at' => $this->dueAt->toIso8601String(),
            'url' => $isRepair
                ? route('teknisi.perbaikan.show', $this->maintenance)
                : route('teknisi.jadwal-pembersihan.index'),
            'action_label' => $isRepair ? 'Lihat perbaikan' : 'Lihat jadwal',
            'message' => $message,
        ];
    }
}
