<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\MaintenanceReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * WAT-21. Kirim pengingat ke semua Teknisi Operasional untuk jadwal perawatan
 * yang akan jatuh tempo, satu kali per kejadian jadwal (dicatat di reminded_at).
 */
class SendMaintenanceReminders extends Command
{
    protected $signature = 'maintenances:send-reminders';

    protected $description = 'Kirim pengingat jadwal perawatan bak ke Teknisi Operasional';

    public function handle(): int
    {
        $teknisi = User::query()->where('role', Role::TeknisiOperasional->value)->get();
        $now = now();
        $jumlah = 0;

        Maintenance::query()
            ->with(['tank.business', 'device.business.owner'])
            ->where('status', Maintenance::STATUS_SCHEDULED)
            ->whereIn('approval_status', [Maintenance::APPROVAL_NOT_REQUIRED, Maintenance::APPROVAL_APPROVED])
            ->where(function ($q) {
                $q->where('type', Maintenance::TYPE_CLEANING)
                    ->orWhere(function ($repair) {
                        $repair->where('type', Maintenance::TYPE_REPAIR)
                            ->whereNotNull('device_id');
                    });
            })
            ->each(function (Maintenance $maintenance) use ($teknisi, $now, &$jumlah) {
                if ($maintenance->type === Maintenance::TYPE_REPAIR) {
                    $device = $maintenance->device;
                    $owner = $device?->business?->owner;
                    if (! $device || ! $owner) {
                        $maintenance->update([
                            'status' => Maintenance::STATUS_CANCELLED,
                            'approval_status' => $maintenance->approval_status === Maintenance::APPROVAL_APPROVED
                                ? Maintenance::APPROVAL_APPROVED
                                : Maintenance::APPROVAL_REJECTED,
                            'rejection_reason' => $maintenance->rejection_reason ?: 'Dibatalkan otomatis karena perangkat/usaha terkait sudah tidak tersedia.',
                        ]);

                        return;
                    }
                }

                $dueAt = $maintenance->reminderDueAt($now);

                if (! $dueAt) {
                    return;
                }

                Notification::send($teknisi, new MaintenanceReminderNotification($maintenance, $dueAt));
                $maintenance->update(['reminded_at' => $now]);
                $jumlah++;
            });

        $this->info("{$jumlah} pengingat jadwal perawatan dikirim.");

        return self::SUCCESS;
    }
}
