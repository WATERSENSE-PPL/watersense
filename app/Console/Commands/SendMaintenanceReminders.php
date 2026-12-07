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
            ->with('tank.business')
            ->where('status', 'scheduled')
            ->whereIn('approval_status', ['not_required', 'approved'])
            ->each(function (Maintenance $maintenance) use ($teknisi, $now, &$jumlah) {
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
