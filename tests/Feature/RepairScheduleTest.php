<?php

namespace Tests\Feature;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\Maintenance;
use App\Models\MaintenanceLog;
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

    public function test_format_tanggal_tidak_valid_mengembalikan_validation_error(): void
    {
        $teknisi = $this->teknisi();
        $device = $this->perangkatPerluDitinjau();

        $this->actingAs($teknisi)
            ->from(route('teknisi.perbaikan.create', $device))
            ->post(route('teknisi.perbaikan.store', $device), [
                'repair_date' => '16-12-2026',
                'start_time' => '09:00',
                'end_time' => '10:00',
                'notes' => 'Format tanggal salah.',
            ])
            ->assertRedirect(route('teknisi.perbaikan.create', $device))
            ->assertSessionHasErrors('repair_date');

        $this->assertDatabaseCount('maintenances', 0);
    }

    public function test_tanggal_setelah_2038_ditolak_dengan_validation_error(): void
    {
        $teknisi = $this->teknisi();
        $device = $this->perangkatPerluDitinjau();

        $this->actingAs($teknisi)
            ->from(route('teknisi.perbaikan.create', $device))
            ->post(route('teknisi.perbaikan.store', $device), [
                'repair_date' => '2040-01-10',
                'start_time' => '09:00',
                'end_time' => '10:00',
                'notes' => 'Tanggal terlalu jauh.',
            ])
            ->assertRedirect(route('teknisi.perbaikan.create', $device))
            ->assertSessionHasErrors('repair_date');

        $this->assertDatabaseCount('maintenances', 0);
    }

    public function test_pengajuan_pending_yang_sudah_kedaluwarsa_tidak_memblokir_pengajuan_baru(): void
    {
        $teknisi = $this->teknisi();
        $device = $this->perangkatPerluDitinjau();

        Maintenance::query()->create([
            'device_id' => $device->id,
            'tank_id' => $device->tank_id,
            'type' => Maintenance::TYPE_REPAIR,
            'title' => 'Perbaikan lama',
            'notes' => 'Pengajuan lama kedaluwarsa.',
            'scheduled_at' => Carbon::parse('2026-12-15 09:00:00', 'Asia/Jakarta'),
            'end_at' => Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'),
            'approval_status' => Maintenance::APPROVAL_PENDING,
            'status' => Maintenance::STATUS_SCHEDULED,
            'created_by' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)
            ->post(route('teknisi.perbaikan.store', $device), [
                'repair_date' => '2026-12-20',
                'start_time' => '09:00',
                'end_time' => '10:00',
                'notes' => 'Pengajuan baru setelah yang lama kedaluwarsa.',
            ])
            ->assertRedirect(route('teknisi.perbaikan.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('maintenances', 2);
    }

    public function test_perbaikan_yang_sudah_disetujui_memblokir_pengajuan_baru_yang_tumpang_tindih(): void
    {
        $teknisi = $this->teknisi();
        $device = $this->perangkatPerluDitinjau();

        Maintenance::query()->create([
            'device_id' => $device->id,
            'tank_id' => $device->tank_id,
            'type' => Maintenance::TYPE_REPAIR,
            'title' => 'Perbaikan disetujui',
            'notes' => 'Sudah disetujui.',
            'scheduled_at' => Carbon::parse('2026-12-18 09:00:00', 'Asia/Jakarta'),
            'end_at' => Carbon::parse('2026-12-18 11:00:00', 'Asia/Jakarta'),
            'approval_status' => Maintenance::APPROVAL_APPROVED,
            'status' => Maintenance::STATUS_SCHEDULED,
            'created_by' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)
            ->get(route('teknisi.perbaikan.create', $device))
            ->assertRedirect(route('teknisi.inventaris.index'))
            ->assertSessionHas('error');

        $this->actingAs($teknisi)
            ->from(route('teknisi.perbaikan.create', $device))
            ->post(route('teknisi.perbaikan.store', $device), [
                'repair_date' => '2026-12-20',
                'start_time' => '09:00',
                'end_time' => '10:00',
                'notes' => 'Tidak boleh karena masih ada yang disetujui aktif.',
            ])
            ->assertRedirect(route('teknisi.perbaikan.create', $device))
            ->assertSessionHasErrors('device');

        $this->assertDatabaseCount('maintenances', 1);
    }

    public function test_teknisi_dapat_menandai_perbaikan_disetujui_sebagai_selesai(): void
    {
        $teknisi = $this->teknisi();
        $device = $this->perangkatPerluDitinjau();
        $maintenance = Maintenance::query()->create([
            'device_id' => $device->id,
            'tank_id' => $device->tank_id,
            'type' => Maintenance::TYPE_REPAIR,
            'title' => 'Perbaikan disetujui',
            'notes' => 'Siap dikerjakan.',
            'scheduled_at' => Carbon::parse('2026-12-15 09:00:00', 'Asia/Jakarta'),
            'end_at' => Carbon::parse('2026-12-15 11:00:00', 'Asia/Jakarta'),
            'approval_status' => Maintenance::APPROVAL_APPROVED,
            'status' => Maintenance::STATUS_SCHEDULED,
            'created_by' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)
            ->post(route('teknisi.perbaikan.complete', $maintenance))
            ->assertRedirect(route('teknisi.perbaikan.show', $maintenance))
            ->assertSessionHas('status');

        $maintenance->refresh();
        $this->assertSame(Maintenance::STATUS_DONE, $maintenance->status);
        $this->assertSame(Maintenance::APPROVAL_APPROVED, $maintenance->approval_status);

        $this->actingAs($teknisi)
            ->get(route('teknisi.perbaikan.show', $maintenance))
            ->assertOk()
            ->assertSee('Perbaikan Selesai');
    }

    public function test_pengajuan_baru_diperbolehkan_setelah_perbaikan_sebelumnya_selesai(): void
    {
        $teknisi = $this->teknisi();
        $device = $this->perangkatPerluDitinjau();

        Maintenance::query()->create([
            'device_id' => $device->id,
            'tank_id' => $device->tank_id,
            'type' => Maintenance::TYPE_REPAIR,
            'title' => 'Perbaikan selesai',
            'notes' => 'Sudah selesai.',
            'scheduled_at' => Carbon::parse('2026-12-15 09:00:00', 'Asia/Jakarta'),
            'end_at' => Carbon::parse('2026-12-15 11:00:00', 'Asia/Jakarta'),
            'approval_status' => Maintenance::APPROVAL_APPROVED,
            'status' => Maintenance::STATUS_DONE,
            'created_by' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)
            ->post(route('teknisi.perbaikan.store', $device), [
                'repair_date' => '2026-12-20',
                'start_time' => '09:00',
                'end_time' => '10:00',
                'notes' => 'Perbaikan lanjutan setelah selesai.',
            ])
            ->assertRedirect(route('teknisi.perbaikan.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('maintenances', 2);
    }

    public function test_catatan_dengan_crlf_dinormalisasi_sebelum_validasi(): void
    {
        $device = $this->perangkatPerluDitinjau();

        $this->actingAs($this->teknisi())
            ->post(route('teknisi.perbaikan.store', $device), [
                'repair_date' => '2026-12-18',
                'start_time' => '09:00',
                'end_time' => '10:00',
                'notes' => "Baris pertama\r\nBaris kedua\rKalibrasi ulang",
            ])
            ->assertRedirect(route('teknisi.perbaikan.index'))
            ->assertSessionHas('status');

        $this->assertSame(
            "Baris pertama\nBaris kedua\nKalibrasi ulang",
            Maintenance::firstOrFail()->notes,
        );
    }

    public function test_catatan_melebihi_batas_setelah_normalisasi_crlf_ditolak(): void
    {
        $device = $this->perangkatPerluDitinjau();

        $this->actingAs($this->teknisi())
            ->post(route('teknisi.perbaikan.store', $device), [
                'repair_date' => '2026-12-18',
                'start_time' => '09:00',
                'end_time' => '10:00',
                'notes' => str_repeat('a', 1999)."\r\n".'b',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('notes');

        $this->assertDatabaseCount('maintenances', 0);
    }

    public function test_menandai_selesai_sebelum_jadwal_ditolak_dan_status_perangkat_tidak_diubah(): void
    {
        $teknisi = $this->teknisi();
        $device = $this->perangkatPerluDitinjau();
        $statusPerangkat = $device->status;

        $maintenance = Maintenance::query()->create([
            'device_id' => $device->id,
            'tank_id' => $device->tank_id,
            'type' => Maintenance::TYPE_REPAIR,
            'title' => 'Perbaikan mendatang',
            'notes' => 'Belum waktunya dikerjakan.',
            'scheduled_at' => Carbon::parse('2026-12-20 09:00:00', 'Asia/Jakarta'),
            'end_at' => Carbon::parse('2026-12-20 11:00:00', 'Asia/Jakarta'),
            'approval_status' => Maintenance::APPROVAL_APPROVED,
            'status' => Maintenance::STATUS_SCHEDULED,
            'created_by' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)
            ->post(route('teknisi.perbaikan.complete', $maintenance))
            ->assertRedirect(route('teknisi.perbaikan.show', $maintenance))
            ->assertSessionHas('error');

        $this->assertSame(Maintenance::STATUS_SCHEDULED, $maintenance->fresh()->status);
        $this->assertSame($statusPerangkat, $device->fresh()->status);
    }

    public function test_perangkat_perlu_tindak_lanjut_dapat_mengajukan_perbaikan_tanpa_menunggu_60_hari(): void
    {
        $teknisi = $this->teknisi();
        $device = $this->perangkatPerluDitinjau([
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(10)->toDateString(),
        ]);

        MaintenanceLog::factory()->create([
            'device_id' => $device->id,
            'performed_at' => Carbon::today('Asia/Jakarta')->toDateString(),
            'result' => MaintenanceLog::RESULT_NEEDS_FOLLOW_UP,
        ]);

        $this->actingAs($teknisi)
            ->get(route('teknisi.perbaikan.create', $device))
            ->assertOk()
            ->assertSee('Perlu tindak lanjut');

        $this->actingAs($teknisi)
            ->post(route('teknisi.perbaikan.store', $device), [
                'repair_date' => '2026-12-18',
                'start_time' => '09:00',
                'end_time' => '10:00',
                'notes' => 'Tindak lanjut hasil inspeksi terbaru.',
            ])
            ->assertRedirect(route('teknisi.perbaikan.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('maintenances', 1);
    }
}
