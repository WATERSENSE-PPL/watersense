<?php

namespace Tests\Feature;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\Maintenance;
use App\Models\Tank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RepairScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-16 08:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function teknisi(): User
    {
        return User::factory()->create(['role' => Role::TeknisiOperasional]);
    }

    private function perangkatPerluDitinjau(array $override = []): Device
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha, 'name' => 'Pemilik Bakso Maju']);
        $business = Business::factory()->create([
            'owner_id' => $owner->id,
            'name' => 'Bakso Maju Jaya',
        ]);
        $tank = Tank::forPoint($business->id, InstallationPoint::Outlet);
        $tank->update([
            'name' => 'Bak Outlet Maju',
            'code' => 'BAK-MAJU-OUT-'.$business->id,
        ]);

        return Device::factory()->create([
            'business_id' => $business->id,
            'tank_id' => $tank->id,
            'device_code' => 'WAT-32-DEV-01',
            'name' => 'Sensor Outlet Maju',
            'installation_point' => InstallationPoint::Outlet,
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(90)->toDateString(),
            ...$override,
        ]);
    }

    public function test_form_pengajuan_memuat_data_perangkat_bak_dan_pelaku_usaha_otomatis(): void
    {
        $device = $this->perangkatPerluDitinjau();

        $this->actingAs($this->teknisi())
            ->get(route('teknisi.perbaikan.create', $device))
            ->assertOk()
            ->assertSee('Ajukan Jadwal Perbaikan')
            ->assertSee('WAT-32-DEV-01')
            ->assertSee('Sensor Outlet Maju')
            ->assertSee('Bak Outlet Maju')
            ->assertSee($device->tank->code)
            ->assertSee('Bakso Maju Jaya')
            ->assertSee('Pemilik Bakso Maju')
            ->assertSee('Perlu Ditinjau');
    }

    public function test_teknisi_dapat_mengajukan_jadwal_perbaikan_untuk_perangkat_perlu_ditinjau(): void
    {
        $teknisi = $this->teknisi();
        $device = $this->perangkatPerluDitinjau();

        $this->actingAs($teknisi)
            ->post(route('teknisi.perbaikan.store', $device), [
                'repair_date' => '2026-12-18',
                'start_time' => '09:30',
                'end_time' => '11:45',
                'notes' => 'Pengecekan kabel dan kalibrasi sensor pH outlet.',
            ])
            ->assertRedirect(route('teknisi.perbaikan.index'))
            ->assertSessionHas('status');

        $maintenance = Maintenance::firstOrFail();
        $this->assertSame($device->id, $maintenance->device_id);
        $this->assertSame($device->tank_id, $maintenance->tank_id);
        $this->assertSame(Maintenance::TYPE_REPAIR, $maintenance->type);
        $this->assertSame(Maintenance::APPROVAL_PENDING, $maintenance->approval_status);
        $this->assertSame(Maintenance::STATUS_SCHEDULED, $maintenance->status);
        $this->assertSame($teknisi->id, $maintenance->created_by);
        $this->assertSame('Pengecekan kabel dan kalibrasi sensor pH outlet.', $maintenance->notes);
        $this->assertSame('2026-12-18 09:30', $maintenance->scheduled_at->timezone('Asia/Jakarta')->format('Y-m-d H:i'));
        $this->assertSame('2026-12-18 11:45', $maintenance->end_at->timezone('Asia/Jakarta')->format('Y-m-d H:i'));
    }

    public function test_pengajuan_ditolak_jika_status_perangkat_bukan_perlu_ditinjau(): void
    {
        $teknisi = $this->teknisi();
        $terlaluBaru = $this->perangkatPerluDitinjau([
            'device_code' => 'DEV-BARU',
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(30)->toDateString(),
        ]);
        $perluInspeksi = $this->perangkatPerluDitinjau([
            'device_code' => 'DEV-LAMA',
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(180)->toDateString(),
        ]);
        $tanpaTanggal = $this->perangkatPerluDitinjau([
            'device_code' => 'DEV-NULL',
            'installed_at' => null,
        ]);

        foreach ([$terlaluBaru, $perluInspeksi, $tanpaTanggal] as $device) {
            $this->actingAs($teknisi)
                ->get(route('teknisi.perbaikan.create', $device))
                ->assertRedirect(route('teknisi.inventaris.index'))
                ->assertSessionHas('error');

            $this->actingAs($teknisi)
                ->post(route('teknisi.perbaikan.store', $device), [
                    'repair_date' => '2026-12-18',
                    'start_time' => '09:00',
                    'end_time' => '11:00',
                    'notes' => 'Perbaikan tidak seharusnya lolos.',
                ])
                ->assertSessionHasErrors('device');
        }

        $this->assertDatabaseCount('maintenances', 0);
    }

    public function test_mencegah_pengajuan_pending_ganda_pada_perangkat_yang_sama(): void
    {
        $teknisi = $this->teknisi();
        $device = $this->perangkatPerluDitinjau();

        $this->actingAs($teknisi)->post(route('teknisi.perbaikan.store', $device), [
            'repair_date' => '2026-12-18',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'notes' => 'Pengajuan pertama untuk kalibrasi.',
        ])->assertRedirect(route('teknisi.perbaikan.index'));

        $this->actingAs($teknisi)
            ->get(route('teknisi.inventaris.index'))
            ->assertOk()
            ->assertSee('Menunggu Persetujuan')
            ->assertDontSee(route('teknisi.perbaikan.create', $device), false);

        $this->actingAs($teknisi)
            ->get(route('teknisi.perbaikan.create', $device))
            ->assertRedirect(route('teknisi.inventaris.index'))
            ->assertSessionHas('error');

        $this->actingAs($teknisi)
            ->post(route('teknisi.perbaikan.store', $device), [
                'repair_date' => '2026-12-19',
                'start_time' => '10:00',
                'end_time' => '12:00',
                'notes' => 'Pengajuan kedua yang harus ditolak.',
            ])
            ->assertSessionHasErrors('device');

        $this->assertDatabaseCount('maintenances', 1);
    }

    public function test_validasi_tanggal_jam_dan_catatan_teknisi(): void
    {
        $teknisi = $this->teknisi();
        $device = $this->perangkatPerluDitinjau();

        $this->actingAs($teknisi)
            ->from(route('teknisi.perbaikan.create', $device))
            ->post(route('teknisi.perbaikan.store', $device), [
                'repair_date' => '2026-12-15',
                'start_time' => '13:00',
                'end_time' => '12:00',
                'notes' => 'oke',
            ])
            ->assertRedirect(route('teknisi.perbaikan.create', $device))
            ->assertSessionHasErrors(['repair_date', 'end_time', 'notes']);

        $this->actingAs($teknisi)
            ->from(route('teknisi.perbaikan.create', $device))
            ->post(route('teknisi.perbaikan.store', $device), [
                'repair_date' => '2026-12-16',
                'start_time' => '07:00',
                'end_time' => '09:00',
                'notes' => 'Jam mulai sudah lewat pada hari ini.',
            ])
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('maintenances', 0);
    }

    public function test_perangkat_tanpa_bak_tetap_dapat_diajukan_bila_berstatus_perlu_ditinjau(): void
    {
        $teknisi = $this->teknisi();
        $device = $this->perangkatPerluDitinjau([
            'tank_id' => null,
            'installation_point' => null,
        ]);

        $this->actingAs($teknisi)
            ->get(route('teknisi.perbaikan.create', $device))
            ->assertOk()
            ->assertSee('Belum ditentukan');

        $this->actingAs($teknisi)
            ->post(route('teknisi.perbaikan.store', $device), [
                'repair_date' => '2026-12-18',
                'start_time' => '09:00',
                'end_time' => '10:30',
                'notes' => 'Pemasangan ulang dan inspeksi unit.',
            ])
            ->assertRedirect(route('teknisi.perbaikan.index'));

        $this->assertDatabaseHas('maintenances', [
            'device_id' => $device->id,
            'tank_id' => null,
            'type' => Maintenance::TYPE_REPAIR,
            'approval_status' => Maintenance::APPROVAL_PENDING,
        ]);
    }

    public function test_pengajuan_pending_menunggu_wat_22_dan_tidak_mengirim_reminder_sebelum_disetujui(): void
    {
        Notification::fake();
        $teknisi = $this->teknisi();
        $device = $this->perangkatPerluDitinjau();

        $this->actingAs($teknisi)->post(route('teknisi.perbaikan.store', $device), [
            'repair_date' => '2026-12-16',
            'start_time' => '14:00',
            'end_time' => '16:00',
            'notes' => 'Pengajuan perbaikan hari ini.',
        ])->assertRedirect(route('teknisi.perbaikan.index'));

        $this->artisan('maintenances:send-reminders')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_role_selain_teknisi_operasional_ditolak(): void
    {
        $device = $this->perangkatPerluDitinjau();

        foreach ([Role::PelakuUsaha, Role::PengawasKawasan] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('teknisi.perbaikan.index'))->assertForbidden();
            $this->actingAs($user)->get(route('teknisi.perbaikan.create', $device))->assertForbidden();
            $this->actingAs($user)->post(route('teknisi.perbaikan.store', $device), [
                'repair_date' => '2026-12-18',
                'start_time' => '09:00',
                'end_time' => '11:00',
                'notes' => 'Akses tidak sah.',
            ])->assertForbidden();
        }
    }
}
