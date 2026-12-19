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

class RepairApprovalTest extends TestCase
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

    private function buatPengajuanPerbaikan(
        ?User $owner = null,
        ?User $teknisi = null,
        array $maintenanceOverride = [],
    ): Maintenance {
        $owner ??= User::factory()->create(['role' => Role::PelakuUsaha, 'name' => 'Pemilik Usaha A']);
        $teknisi ??= User::factory()->create(['role' => Role::TeknisiOperasional, 'name' => 'Teknisi Budi']);

        $business = Business::factory()->create([
            'owner_id' => $owner->id,
            'name' => 'Kedai Air '.$owner->id,
        ]);

        $tank = Tank::forPoint($business->id, InstallationPoint::Outlet);
        $tank->update([
            'name' => 'Bak Outlet '.$business->id,
            'code' => 'BAK-OUT-'.$business->id,
        ]);

        $device = Device::factory()->create([
            'business_id' => $business->id,
            'tank_id' => $tank->id,
            'device_code' => 'DEV-WAT22-'.$business->id,
            'name' => 'Sensor Outlet '.$business->id,
            'installation_point' => InstallationPoint::Outlet,
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(90)->toDateString(),
        ]);

        $scheduledAt = Carbon::parse('2026-12-18 09:00', 'Asia/Jakarta');
        $endAt = Carbon::parse('2026-12-18 11:00', 'Asia/Jakarta');

        return Maintenance::query()->create([
            'device_id' => $device->id,
            'tank_id' => $tank->id,
            'type' => Maintenance::TYPE_REPAIR,
            'title' => 'Perbaikan perangkat: '.$device->device_code,
            'notes' => 'Sensor pH tidak stabil dan perlu kalibrasi.',
            'scheduled_at' => $scheduledAt,
            'end_at' => $endAt,
            'approval_status' => Maintenance::APPROVAL_PENDING,
            'status' => Maintenance::STATUS_SCHEDULED,
            'created_by' => $teknisi->id,
            'status_history' => [
                Maintenance::historyEntry(
                    'submitted',
                    'Pengajuan jadwal perbaikan dibuat oleh teknisi',
                    $teknisi,
                    $scheduledAt,
                    $endAt,
                    'Sensor pH tidak stabil dan perlu kalibrasi.',
                ),
            ],
            ...$maintenanceOverride,
        ]);
    }

    public function test_pelaku_usaha_melihat_daftar_pengajuan_perbaikan_miliknya_saja(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha, 'name' => 'Ibu Sari']);
        $otherOwner = User::factory()->create(['role' => Role::PelakuUsaha, 'name' => 'Pak Doni']);
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional, 'name' => 'Teknisi Andi']);

        $ownedRepair = $this->buatPengajuanPerbaikan($owner, $teknisi);
        $otherRepair = $this->buatPengajuanPerbaikan($otherOwner, $teknisi, [
            'notes' => 'Masalah rahasia usaha lain.',
        ]);

        // Jadwal pembersihan (cleaning) tidak boleh muncul di daftar persetujuan perbaikan.
        Maintenance::query()->create([
            'tank_id' => $ownedRepair->tank_id,
            'type' => Maintenance::TYPE_CLEANING,
            'title' => 'Pembersihan Rutin',
            'scheduled_at' => Carbon::parse('2026-12-20 08:00', 'Asia/Jakarta'),
            'cycle_days' => 30,
            'approval_status' => Maintenance::APPROVAL_NOT_REQUIRED,
            'status' => Maintenance::STATUS_SCHEDULED,
            'created_by' => $teknisi->id,
        ]);

        $this->actingAs($owner)
            ->get(route('usaha.perbaikan.index'))
            ->assertOk()
            ->assertSee($ownedRepair->device->device_code)
            ->assertSee($ownedRepair->tank->name)
            ->assertSee('Teknisi Andi')
            ->assertSee('Sensor pH tidak stabil dan perlu kalibrasi.')
            ->assertSee('18-12-2026')
            ->assertSee('09:00')
            ->assertDontSee($otherRepair->device->device_code)
            ->assertDontSee('Masalah rahasia usaha lain.')
            ->assertDontSee('Pembersihan Rutin');
    }

    public function test_pelaku_usaha_melihat_detail_dan_riwayat_pengajuan(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $repair = $this->buatPengajuanPerbaikan($owner);

        $this->actingAs($owner)
            ->get(route('usaha.perbaikan.show', $repair))
            ->assertOk()
            ->assertSee('Detail Pengajuan Jadwal Perbaikan')
            ->assertSee('Riwayat Perubahan Pengajuan')
            ->assertSee('Tindak Lanjut Pelaku Usaha')
            ->assertSee('Setujui Jadwal')
            ->assertSee('Usulkan Perubahan Jadwal')
            ->assertSee('Tolak Pengajuan')
            ->assertSee('Ganti Pilihan')
            ->assertSee("x-show=\"action === 'approve'\"", false)
            ->assertSee("x-show=\"action === 'propose'\"", false)
            ->assertSee("x-show=\"action === 'reject'\"", false)
            ->assertSee($repair->device->device_code)
            ->assertSee($repair->tank->name)
            ->assertSee($repair->creator->name)
            ->assertSee('Pengajuan jadwal perbaikan dibuat oleh teknisi');
    }

    public function test_pelaku_usaha_lain_tidak_dapat_mengakses_atau_memproses_pengajuan(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $otherOwner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $repair = $this->buatPengajuanPerbaikan($owner);

        $this->actingAs($otherOwner)->get(route('usaha.perbaikan.show', $repair))->assertNotFound();
        $this->actingAs($otherOwner)->post(route('usaha.perbaikan.approve', $repair))->assertNotFound();
        $this->actingAs($otherOwner)->post(route('usaha.perbaikan.propose', $repair), [
            'repair_date' => '2026-12-20',
            'start_time' => '10:00',
            'end_time' => '12:00',
        ])->assertNotFound();
        $this->actingAs($otherOwner)->post(route('usaha.perbaikan.reject', $repair), [
            'rejection_reason' => 'Bukan pemilik namun mencoba menolak.',
        ])->assertNotFound();

        $this->assertSame(Maintenance::APPROVAL_PENDING, $repair->fresh()->approval_status);
    }

    public function test_pelaku_usaha_dapat_menyetujui_jadwal_perbaikan(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $repair = $this->buatPengajuanPerbaikan($owner, maintenanceOverride: [
            'scheduled_at' => Carbon::parse('2026-12-16 14:00', 'Asia/Jakarta'),
            'end_at' => Carbon::parse('2026-12-16 16:00', 'Asia/Jakarta'),
        ]);

        $this->actingAs($owner)
            ->post(route('usaha.perbaikan.approve', $repair))
            ->assertRedirect(route('usaha.perbaikan.show', $repair))
            ->assertSessionHas('status');

        $repair->refresh();
        $this->assertSame(Maintenance::APPROVAL_APPROVED, $repair->approval_status);
        $this->assertSame($owner->id, $repair->approved_by);
        $this->assertNotNull($repair->approved_at);
        $this->assertCount(2, $repair->changeHistory());
        $this->assertSame('approved', $repair->changeHistory()[1]['action']);

        // Setelah disetujui, pengingat jadwal aktif (H-24 jam).
        $this->artisan('maintenances:send-reminders')->assertSuccessful();
        $this->assertNotNull($repair->fresh()->reminded_at);
    }

    public function test_pelaku_usaha_dapat_mengusulkan_perubahan_jadwal_dan_dikembalikan_ke_teknisi(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $repair = $this->buatPengajuanPerbaikan($owner, $teknisi);

        $this->actingAs($owner)
            ->post(route('usaha.perbaikan.propose', $repair), [
                'repair_date' => '2026-12-21',
                'start_time' => '15:00',
                'end_time' => '17:00',
                'proposal_notes' => 'Outlet baru sepi di sore hari.',
            ])
            ->assertRedirect(route('usaha.perbaikan.show', $repair))
            ->assertSessionHas('status');

        $repair->refresh();
        $this->assertSame(Maintenance::APPROVAL_RESCHEDULE_PROPOSED, $repair->approval_status);
        $this->assertSame('2026-12-21 15:00', $repair->proposed_scheduled_at->timezone('Asia/Jakarta')->format('Y-m-d H:i'));
        $this->assertSame('2026-12-21 17:00', $repair->proposed_end_at->timezone('Asia/Jakarta')->format('Y-m-d H:i'));
        $this->assertSame('Outlet baru sepi di sore hari.', $repair->proposal_notes);
        $this->assertCount(2, $repair->changeHistory());
        $this->assertSame('reschedule_proposed', $repair->changeHistory()[1]['action']);

        // Pelaku usaha tidak bisa memproses ulang selama menunggu persetujuan teknisi.
        $this->actingAs($owner)
            ->post(route('usaha.perbaikan.approve', $repair))
            ->assertRedirect(route('usaha.perbaikan.show', $repair))
            ->assertSessionHas('error');

        // Teknisi melihat usulan perubahan jadwal dan dapat menyetujuinya.
        $this->actingAs($teknisi)
            ->get(route('teknisi.perbaikan.show', $repair))
            ->assertOk()
            ->assertSee('21-12-2026 · 15:00 – 17:00')
            ->assertSee('Outlet baru sepi di sore hari.')
            ->assertSee('Setujui Usulan Jadwal');

        $this->actingAs($teknisi)
            ->post(route('teknisi.perbaikan.approve-reschedule', $repair))
            ->assertRedirect(route('teknisi.perbaikan.show', $repair))
            ->assertSessionHas('status');

        $repair->refresh();
        $this->assertSame(Maintenance::APPROVAL_APPROVED, $repair->approval_status);
        $this->assertSame('2026-12-21 15:00', $repair->scheduled_at->timezone('Asia/Jakarta')->format('Y-m-d H:i'));
        $this->assertSame('2026-12-21 17:00', $repair->end_at->timezone('Asia/Jakarta')->format('Y-m-d H:i'));
        $this->assertCount(3, $repair->changeHistory());
        $this->assertSame('reschedule_approved', $repair->changeHistory()[2]['action']);
    }

    public function test_teknisi_dapat_menolak_usulan_perubahan_jadwal_dan_perangkat_bisa_diajukan_lagi(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $repair = $this->buatPengajuanPerbaikan($owner, $teknisi);

        $this->actingAs($owner)->post(route('usaha.perbaikan.propose', $repair), [
            'repair_date' => '2026-12-22',
            'start_time' => '18:00',
            'end_time' => '20:00',
            'proposal_notes' => 'Malam hari saja.',
        ]);

        $this->actingAs($teknisi)
            ->post(route('teknisi.perbaikan.reject-reschedule', $repair), [
                'rejection_reason' => 'Tim teknisi hanya bertugas di jam kerja.',
            ])
            ->assertRedirect(route('teknisi.perbaikan.show', $repair))
            ->assertSessionHas('status');

        $repair->refresh();
        $this->assertSame(Maintenance::APPROVAL_REJECTED, $repair->approval_status);
        $this->assertSame(Maintenance::STATUS_CANCELLED, $repair->status);
        $this->assertSame('Tim teknisi hanya bertugas di jam kerja.', $repair->rejection_reason);
        $this->assertCount(3, $repair->changeHistory());
        $this->assertSame('reschedule_rejected', $repair->changeHistory()[2]['action']);

        // Karena sudah ditolak, tidak ada pending aktif lagi di WAT-32 sehingga dapat diajukan ulang.
        $this->assertFalse(Maintenance::pendingRepairForDevice($repair->device_id)->exists());
    }

    public function test_pelaku_usaha_dapat_menolak_pengajuan_dengan_alasan_wajib(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $repair = $this->buatPengajuanPerbaikan($owner);

        $this->actingAs($owner)
            ->from(route('usaha.perbaikan.show', $repair))
            ->post(route('usaha.perbaikan.reject', $repair), [
                'rejection_reason' => '',
            ])
            ->assertRedirect(route('usaha.perbaikan.show', $repair))
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($owner)
            ->post(route('usaha.perbaikan.reject', $repair), [
                'rejection_reason' => 'Sedang ada renovasi area IPAL sepanjang minggu ini.',
            ])
            ->assertRedirect(route('usaha.perbaikan.show', $repair))
            ->assertSessionHas('status');

        $repair->refresh();
        $this->assertSame(Maintenance::APPROVAL_REJECTED, $repair->approval_status);
        $this->assertSame(Maintenance::STATUS_CANCELLED, $repair->status);
        $this->assertSame('Sedang ada renovasi area IPAL sepanjang minggu ini.', $repair->rejection_reason);
        $this->assertCount(2, $repair->changeHistory());
        $this->assertSame('rejected', $repair->changeHistory()[1]['action']);
    }

    public function test_validasi_usulan_perubahan_jadwal(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $repair = $this->buatPengajuanPerbaikan($owner);

        $this->actingAs($owner)
            ->from(route('usaha.perbaikan.show', $repair))
            ->post(route('usaha.perbaikan.propose', $repair), [
                'repair_date' => '2026-12-15',
                'start_time' => '14:00',
                'end_time' => '12:00',
            ])
            ->assertRedirect(route('usaha.perbaikan.show', $repair))
            ->assertSessionHasErrors(['repair_date', 'end_time']);

        $this->actingAs($owner)
            ->from(route('usaha.perbaikan.show', $repair))
            ->post(route('usaha.perbaikan.propose', $repair), [
                'repair_date' => '2026-12-16',
                'start_time' => '07:00',
                'end_time' => '09:00',
            ])
            ->assertSessionHasErrors('start_time');

        $this->assertSame(Maintenance::APPROVAL_PENDING, $repair->fresh()->approval_status);
    }

    public function test_dashboard_pelaku_usaha_menautkan_ke_persetujuan_perbaikan(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        Business::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($owner)
            ->get(route('usaha.dashboard'))
            ->assertOk()
            ->assertSee('Persetujuan perbaikan')
            ->assertSee(route('usaha.perbaikan.index'));
    }

    public function test_role_lain_ditolak_di_endpoint_persetujuan_dan_konfirmasi(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $pengawas = User::factory()->create(['role' => Role::PengawasKawasan]);
        $repair = $this->buatPengajuanPerbaikan($owner, $teknisi);

        foreach ([$teknisi, $pengawas] as $user) {
            $this->actingAs($user)->get(route('usaha.perbaikan.index'))->assertForbidden();
            $this->actingAs($user)->get(route('usaha.perbaikan.show', $repair))->assertForbidden();
            $this->actingAs($user)->post(route('usaha.perbaikan.approve', $repair))->assertForbidden();
        }

        foreach ([$owner, $pengawas] as $user) {
            $this->actingAs($user)->get(route('teknisi.perbaikan.show', $repair))->assertForbidden();
            $this->actingAs($user)->post(route('teknisi.perbaikan.approve-reschedule', $repair))->assertForbidden();
            $this->actingAs($user)->post(route('teknisi.perbaikan.reject-reschedule', $repair), [
                'rejection_reason' => 'Tidak berhak.',
            ])->assertForbidden();
        }
    }

    public function test_approval_ditolak_jika_jadwal_sudah_lewat(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $repair = $this->buatPengajuanPerbaikan($owner, maintenanceOverride: [
            'scheduled_at' => Carbon::parse('2026-12-16 07:00', 'Asia/Jakarta'),
            'end_at' => Carbon::parse('2026-12-16 07:30', 'Asia/Jakarta'),
        ]);

        $this->actingAs($owner)
            ->post(route('usaha.perbaikan.approve', $repair))
            ->assertRedirect(route('usaha.perbaikan.show', $repair))
            ->assertSessionHas('error');

        $this->assertSame(Maintenance::APPROVAL_PENDING, $repair->fresh()->approval_status);
    }

    public function test_approval_ditolak_jika_bentrok_dengan_jadwal_disetujui_lain(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $repair = $this->buatPengajuanPerbaikan($owner);
        $other = $this->buatPengajuanPerbaikan($owner, maintenanceOverride: [
            'device_id' => $repair->device_id,
            'tank_id' => $repair->tank_id,
            'scheduled_at' => Carbon::parse('2026-12-18 10:00', 'Asia/Jakarta'),
            'end_at' => Carbon::parse('2026-12-18 12:00', 'Asia/Jakarta'),
            'approval_status' => Maintenance::APPROVAL_APPROVED,
            'approved_by' => $owner->id,
            'approved_at' => now(),
        ]);

        $this->assertNotSame($repair->id, $other->id);

        $this->actingAs($owner)
            ->post(route('usaha.perbaikan.approve', $repair))
            ->assertRedirect(route('usaha.perbaikan.show', $repair))
            ->assertSessionHas('error');

        $this->assertSame(Maintenance::APPROVAL_PENDING, $repair->fresh()->approval_status);
    }

    public function test_format_tanggal_usulan_tidak_valid_mengembalikan_validation_error(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $repair = $this->buatPengajuanPerbaikan($owner);

        $this->actingAs($owner)
            ->from(route('usaha.perbaikan.show', $repair))
            ->post(route('usaha.perbaikan.propose', $repair), [
                'repair_date' => '18/12/2026',
                'start_time' => '10:00',
                'end_time' => '11:00',
            ])
            ->assertRedirect(route('usaha.perbaikan.show', $repair))
            ->assertSessionHasErrors('repair_date');
    }

    public function test_akses_non_perbaikan_mengembalikan_404_konsisten(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $tank = Tank::forPoint($business->id, InstallationPoint::Outlet);
        $cleaning = Maintenance::query()->create([
            'tank_id' => $tank->id,
            'type' => Maintenance::TYPE_CLEANING,
            'title' => 'Pembersihan',
            'scheduled_at' => Carbon::parse('2026-12-20 08:00', 'Asia/Jakarta'),
            'cycle_days' => 30,
            'approval_status' => Maintenance::APPROVAL_NOT_REQUIRED,
            'status' => Maintenance::STATUS_SCHEDULED,
            'created_by' => $teknisi->id,
        ]);

        $this->actingAs($owner)->get(route('usaha.perbaikan.show', $cleaning))->assertNotFound();
        $this->actingAs($owner)->post(route('usaha.perbaikan.approve', $cleaning))->assertNotFound();
    }

    public function test_pengajuan_kedaluwarsa_tidak_dapat_ditolak_atau_diusulkan_ulang(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $repair = $this->buatPengajuanPerbaikan($owner, maintenanceOverride: [
            'scheduled_at' => Carbon::parse('2026-12-16 07:00', 'Asia/Jakarta'),
            'end_at' => Carbon::parse('2026-12-16 07:30', 'Asia/Jakarta'),
        ]);

        $this->actingAs($owner)
            ->get(route('usaha.perbaikan.show', $repair))
            ->assertOk()
            ->assertSee('Menunggu Persetujuan')
            ->assertDontSee('Tindak Lanjut Pelaku Usaha');

        $this->actingAs($owner)
            ->post(route('usaha.perbaikan.reject', $repair), [
                'rejection_reason' => 'Jadwal sudah terlewat.',
            ])
            ->assertRedirect(route('usaha.perbaikan.show', $repair))
            ->assertSessionHas('error');

        $this->actingAs($owner)
            ->post(route('usaha.perbaikan.propose', $repair), [
                'repair_date' => '2026-12-18',
                'start_time' => '10:00',
                'end_time' => '11:00',
            ])
            ->assertRedirect(route('usaha.perbaikan.show', $repair))
            ->assertSessionHas('error');

        $repair->refresh();
        $this->assertSame(Maintenance::APPROVAL_PENDING, $repair->approval_status);
        $this->assertSame(Maintenance::STATUS_SCHEDULED, $repair->status);
    }

    public function test_detail_perbaikan_selesai_menampilkan_label_selesai(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $repair = $this->buatPengajuanPerbaikan($owner, maintenanceOverride: [
            'scheduled_at' => Carbon::parse('2026-12-15 09:00', 'Asia/Jakarta'),
            'end_at' => Carbon::parse('2026-12-15 11:00', 'Asia/Jakarta'),
            'approval_status' => Maintenance::APPROVAL_APPROVED,
            'status' => Maintenance::STATUS_DONE,
        ]);

        $this->actingAs($owner)
            ->get(route('usaha.perbaikan.show', $repair))
            ->assertOk()
            ->assertSee('Perbaikan Selesai')
            ->assertDontSee('Disetujui');
    }
}
