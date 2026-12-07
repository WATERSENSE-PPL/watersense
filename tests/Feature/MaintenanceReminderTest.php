<?php

namespace Tests\Feature;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Business;
use App\Models\Maintenance;
use App\Models\Tank;
use App\Models\User;
use App\Notifications\MaintenanceReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** WAT-21: pengingat jadwal maintenance untuk Teknisi Operasional. */
class MaintenanceReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-07 08:00:00');
        config(['maintenance.reminder_lead_hours' => 24]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_teknisi_menerima_pengingat_untuk_jadwal_dalam_24_jam(): void
    {
        Notification::fake();
        $teknisi = User::factory()->count(2)->create(['role' => Role::TeknisiOperasional]);
        $pelakuUsaha = User::factory()->create(['role' => Role::PelakuUsaha]);
        $jadwal = $this->jadwal(now()->addHours(10));

        $this->artisan('maintenances:send-reminders')->assertSuccessful();

        Notification::assertSentTo($teknisi, MaintenanceReminderNotification::class,
            fn ($notification) => $notification->maintenance->is($jadwal)
                && $notification->dueAt->equalTo(now()->addHours(10)));
        Notification::assertNotSentTo($pelakuUsaha, MaintenanceReminderNotification::class);
        $this->assertTrue($jadwal->fresh()->reminded_at->equalTo(now()));
    }

    public function test_jadwal_yang_masih_jauh_tidak_diingatkan(): void
    {
        Notification::fake();
        User::factory()->create(['role' => Role::TeknisiOperasional]);
        $jadwal = $this->jadwal(now()->addDays(3));

        $this->artisan('maintenances:send-reminders')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertNull($jadwal->fresh()->reminded_at);
    }

    public function test_pengingat_hanya_dikirim_sekali_per_kejadian_jadwal(): void
    {
        Notification::fake();
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $this->jadwal(now()->addHours(5));

        $this->artisan('maintenances:send-reminders');
        $this->travel(2)->hours();
        $this->artisan('maintenances:send-reminders');

        Notification::assertSentToTimes($teknisi, MaintenanceReminderNotification::class, 1);
    }

    public function test_jadwal_siklus_diingatkan_lagi_untuk_kejadian_berikutnya(): void
    {
        Notification::fake();
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $jadwal = $this->jadwal(now()->addHours(5), cycleDays: 7);

        $this->artisan('maintenances:send-reminders');

        // Lewat jadwal pertama, lalu masuk H-1 kejadian kedua (7 hari kemudian).
        $this->travelTo(now()->addDays(6)->addHours(10));
        $this->artisan('maintenances:send-reminders');

        Notification::assertSentToTimes($teknisi, MaintenanceReminderNotification::class, 2);
        $this->assertTrue($jadwal->fresh()->nextDueAt()->equalTo(Carbon::parse('2026-12-14 13:00:00')));
    }

    public function test_jadwal_selesai_dibatalkan_atau_belum_disetujui_tidak_diingatkan(): void
    {
        Notification::fake();
        User::factory()->create(['role' => Role::TeknisiOperasional]);
        $this->jadwal(now()->addHours(3), attributes: ['status' => 'done']);
        $this->jadwal(now()->addHours(3), attributes: ['status' => 'cancelled']);
        $this->jadwal(now()->addHours(3), attributes: ['approval_status' => 'pending']);

        $this->artisan('maintenances:send-reminders')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_jadwal_tanpa_siklus_yang_sudah_lewat_tidak_diingatkan(): void
    {
        Notification::fake();
        User::factory()->create(['role' => Role::TeknisiOperasional]);
        $jadwal = $this->jadwal(now()->subHour(), cycleDays: null);

        $this->artisan('maintenances:send-reminders')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertNull($jadwal->nextDueAt());
    }

    public function test_pengingat_tampil_di_halaman_notifikasi_teknisi(): void
    {
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $this->jadwal(now()->addHours(4), tankName: 'Bak Grease Trap');

        $this->artisan('maintenances:send-reminders');

        $this->actingAs($teknisi)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Pengingat perawatan')
            ->assertSee('Pembersihan siklus: Bak Grease Trap')
            ->assertSee('07 Dec 2026, 12:00')
            ->assertSee(route('teknisi.jadwal-pembersihan.index'), false);
    }

    public function test_halaman_jadwal_menampilkan_jadwal_berikutnya_dan_penanda_segera(): void
    {
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $this->jadwal(Carbon::parse('2026-11-30 07:00:00'), cycleDays: 8);

        $this->actingAs($teknisi)
            ->get(route('teknisi.jadwal-pembersihan.index'))
            ->assertOk()
            ->assertSee('Jadwal berikutnya')
            ->assertSee('08 Dec 2026, 07:00')
            ->assertSee('Segera');
    }

    public function test_teknisi_melihat_ikon_notifikasi_di_navigasi(): void
    {
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);

        $this->actingAs($teknisi)
            ->get(route('teknisi.jadwal-pembersihan.index'))
            ->assertOk()
            ->assertSee(route('notifications.index'), false);
    }

    private function jadwal(
        Carbon $scheduledAt,
        ?int $cycleDays = 30,
        string $tankName = 'Bak Inlet',
        array $attributes = [],
    ): Maintenance {
        $business = Business::factory()->create();
        $tank = Tank::create([
            'business_id' => $business->id,
            'name' => $tankName,
            'type' => InstallationPoint::Inlet,
            'sequence' => 1,
        ]);

        return $tank->maintenances()->create([
            'type' => 'cleaning',
            'title' => 'Pembersihan siklus: '.$tankName,
            'scheduled_at' => $scheduledAt,
            'cycle_days' => $cycleDays,
            'created_by' => User::factory()->create(['role' => Role::TeknisiOperasional])->id,
            ...$attributes,
        ]);
    }
}
