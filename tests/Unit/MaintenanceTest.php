<?php

namespace Tests\Unit;

use App\Models\Maintenance;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_jadwal_yang_belum_tiba_mengembalikan_jadwal_pertama(): void
    {
        $maintenance = new Maintenance([
            'scheduled_at' => '2026-12-20 08:00:00',
            'cycle_days' => 30,
        ]);

        $this->assertTrue(
            $maintenance->nextDueAt(Carbon::parse('2026-12-14 08:00:00'))
                ->equalTo(Carbon::parse('2026-12-20 08:00:00')),
        );
    }

    public function test_jadwal_siklus_menghitung_kejadian_berikutnya_dari_siklus(): void
    {
        $maintenance = new Maintenance([
            'scheduled_at' => '2026-11-14 08:00:00',
            'cycle_days' => 30,
        ]);

        $this->assertTrue(
            $maintenance->nextDueAt(Carbon::parse('2026-12-14 08:00:00'))
                ->equalTo(Carbon::parse('2026-12-14 08:00:00')),
        );
    }

    public function test_jadwal_tanpa_siklus_yang_sudah_lewat_tidak_memiliki_kejadian_berikutnya(): void
    {
        $maintenance = new Maintenance([
            'scheduled_at' => '2026-12-01 08:00:00',
            'cycle_days' => null,
        ]);

        $this->assertNull($maintenance->nextDueAt(Carbon::parse('2026-12-14 08:00:00')));
    }

    public function test_jadwal_siklus_yang_sudah_diingatkan_tidak_mengirim_pengingat_ulang(): void
    {
        config(['maintenance.reminder_lead_hours' => 24]);

        $maintenance = new Maintenance([
            'scheduled_at' => '2026-12-13 08:00:00',
            'cycle_days' => 30,
            'reminded_at' => '2026-12-12 08:00:00',
        ]);

        $this->assertNull(
            $maintenance->reminderDueAt(Carbon::parse('2026-12-13 08:00:00')),
        );
    }
}
