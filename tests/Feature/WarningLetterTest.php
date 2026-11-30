<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Area;
use App\Models\Business;
use App\Models\Device;
use App\Models\Incident;
use App\Models\User;
use App\Models\WarningLetter;
use App\Notifications\WarningLetterNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WarningLetterTest extends TestCase
{
    use RefreshDatabase;

    private ?User $pengawasAktif = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Oktober 2026 sudah berakhir, November 2026 masih berjalan.
        $this->travelTo(Carbon::parse('2026-11-15 09:00:00'));
    }

    private function pengawas(): User
    {
        return $this->pengawasAktif ??= User::factory()->create(['role' => Role::PengawasKawasan]);
    }

    /** @return array{0: User, 1: Business, 2: Incident} */
    private function pelanggaran(string $namaUsaha = 'Warung Bu Sari', string $waktu = '2026-10-10 08:00:00'): array
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $area = Area::create(['name' => 'Kawasan '.$namaUsaha]);
        $area->supervisors()->sync([$this->pengawas()->id]);
        $business = Business::factory()->create([
            'owner_id' => $owner->id,
            'area_id' => $area->id,
            'name' => $namaUsaha,
        ]);
        $device = Device::factory()->create(['business_id' => $business->id, 'device_code' => 'WS-'.strtoupper(substr(md5($namaUsaha), 0, 4))]);

        return [$owner, $business, $this->insiden($device, $waktu)];
    }

    private function insiden(Device $device, string $waktu, array $override = []): Incident
    {
        return Incident::factory()->create(array_merge([
            'device_id' => $device->id,
            'parameter' => 'ph',
            'value' => 10.5,
            'threshold' => 8.5,
            'severity' => 'critical',
            'created_at' => $waktu,
        ], $override));
    }

    private function dataSurat(array $override = []): array
    {
        return array_merge([
            'type' => 'warning',
            'subject' => 'Peringatan pH limbah melebihi baku mutu',
            'body' => 'Hasil pemantauan menunjukkan pH limbah di atas ambang batas. Segera lakukan perbaikan pengolahan.',
            'follow_up_deadline' => now()->addDays(14)->toDateString(),
        ], $override);
    }

    private function rute(string $nama, Business $business, string $bulan = '2026-10'): string
    {
        return route($nama, ['business' => $business, 'period' => $bulan]);
    }

    public function test_rekap_bulanan_satu_baris_per_usaha_untuk_bulan_terakhir_yang_selesai(): void
    {
        [, $business, $incident] = $this->pelanggaran('Warung Bu Sari');
        $this->insiden($incident->device, '2026-10-20 10:00:00', ['severity' => 'warning']);
        $this->pelanggaran('Kedai November', '2026-11-02 10:00:00');
        $area = Area::create(['name' => 'Kawasan Dago']);
        $area->supervisors()->sync([$this->pengawas()->id]);
        $business->update(['area_id' => $area->id]);

        $this->actingAs($this->pengawas())
            ->get(route('pengawas.pelanggaran.index'))
            ->assertOk()
            ->assertSee('1–31 Oktober 2026')
            ->assertSee('Warung Bu Sari')
            ->assertSee('Kawasan Dago')
            ->assertSee('Terbitkan surat')
            ->assertDontSee('Kedai November')
            ->assertSee('bisa disurati mulai 1 Desember 2026')
            ->assertViewHas('businesses', fn ($rows) => $rows->total() === 1
                && $rows->first()->violations_count === 2
                && $rows->first()->critical_count === 1);
    }

    public function test_bulan_tidak_valid_atau_berjalan_di_rekap_kembali_ke_bulan_terakhir(): void
    {
        $this->pelanggaran();

        foreach (['2026-11', '2026-13', 'abc'] as $bulan) {
            $this->actingAs($this->pengawas())
                ->get(route('pengawas.pelanggaran.index', ['bulan' => $bulan]))
                ->assertOk()
                ->assertSee('1–31 Oktober 2026');
        }
    }

    public function test_rekap_kosong_menjelaskan_penyebab(): void
    {
        $this->actingAs($this->pengawas())
            ->get(route('pengawas.pelanggaran.index'))
            ->assertOk()
            ->assertSee('Tidak ada pelanggaran pada Oktober 2026');
    }

    public function test_pengawas_hanya_melihat_usaha_di_kawasan_tugasnya(): void
    {
        [, $assignedBusiness] = $this->pelanggaran('Usaha Kawasan Tugas');
        $otherOwner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $otherArea = Area::create(['name' => 'Kawasan Pengawas Lain']);
        $otherBusiness = Business::factory()->create([
            'owner_id' => $otherOwner->id,
            'area_id' => $otherArea->id,
            'name' => 'Usaha Kawasan Lain',
        ]);
        $otherDevice = Device::factory()->create(['business_id' => $otherBusiness->id]);
        $this->insiden($otherDevice, '2026-10-10 08:00:00');

        $this->actingAs($this->pengawas())
            ->get(route('pengawas.pelanggaran.index'))
            ->assertOk()
            ->assertSee('Usaha Kawasan Tugas')
            ->assertDontSee('Usaha Kawasan Lain');

        $this->actingAs($this->pengawas())
            ->get(route('pengawas.surat.create', ['business' => $otherBusiness, 'period' => '2026-10']))
            ->assertNotFound();

        $this->actingAs($this->pengawas())
            ->post($this->rute('pengawas.surat.store', $assignedBusiness), $this->dataSurat())
            ->assertRedirect();
        $letter = WarningLetter::query()->firstOrFail();
        $unassignedSupervisor = User::factory()->create(['role' => Role::PengawasKawasan]);

        $this->actingAs($unassignedSupervisor)
            ->get(route('pengawas.surat.index'))
            ->assertOk()
            ->assertDontSee($letter->subject);
        $this->actingAs($unassignedSupervisor)
            ->get(route('pengawas.surat.show', $letter))
            ->assertNotFound();
    }

    public function test_role_selain_pengawas_tidak_bisa_menerbitkan_surat(): void
    {
        [, $business] = $this->pelanggaran();

        foreach ([Role::PelakuUsaha, Role::TeknisiOperasional] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('pengawas.pelanggaran.index'))->assertForbidden();
            $this->actingAs($user)->get($this->rute('pengawas.surat.create', $business))->assertForbidden();
            $this->actingAs($user)->post($this->rute('pengawas.surat.store', $business), $this->dataSurat())->assertForbidden();
        }

        $this->assertDatabaseCount('warning_letters', 0);
    }

    public function test_form_surat_merekap_hanya_pelanggaran_usaha_dan_bulan_itu(): void
    {
        [, $business, $incident] = $this->pelanggaran('Kedai Mawar', '2026-10-01 00:00:00');
        $device = $incident->device;
        $akhir = $this->insiden($device, '2026-10-31 23:59:59', ['parameter' => 'tds']);
        $this->insiden($device, '2026-09-30 23:59:59', ['status' => 'resolved', 'resolved_at' => '2026-09-30 23:59:59']);
        $this->insiden($device, '2026-11-01 00:00:00');
        $this->pelanggaran('Warung Lain');

        $this->actingAs($this->pengawas())
            ->get($this->rute('pengawas.surat.create', $business))
            ->assertOk()
            ->assertSee('Kedai Mawar')
            ->assertSee('1–31 Oktober 2026')
            ->assertSee('10,50')
            ->assertViewHas('violations', fn ($rows) => $rows->pluck('id')->all() === [$incident->id, $akhir->id]);
    }

    public function test_bulan_berjalan_tidak_valid_dan_tanpa_pelanggaran_memberi_404(): void
    {
        [, $business, $incident] = $this->pelanggaran();
        $this->insiden($incident->device, '2026-11-02 10:00:00');
        $pengawas = $this->pengawas();

        foreach (['2026-11', '2026-12', '2026-13', '2026-09'] as $bulan) {
            $this->actingAs($pengawas)->get($this->rute('pengawas.surat.create', $business, $bulan))->assertNotFound();
            $this->actingAs($pengawas)->post($this->rute('pengawas.surat.store', $business, $bulan), $this->dataSurat())->assertNotFound();
        }

        $this->assertDatabaseCount('warning_letters', 0);
    }

    public function test_periode_tetap_benar_saat_hari_ini_tanggal_31(): void
    {
        $this->travelTo(Carbon::parse('2026-03-31 12:00:00'));
        [, $business] = $this->pelanggaran('Warung Februari', '2026-02-28 12:00:00');

        $this->actingAs($this->pengawas())
            ->get($this->rute('pengawas.surat.create', $business, '2026-02'))
            ->assertOk()
            ->assertSee('1–28 Februari 2026');
    }

    public function test_pengawas_menerbitkan_surat_bulanan_dan_pemilik_dinotifikasi(): void
    {
        Notification::fake();
        [$owner, $business, $incident] = $this->pelanggaran();
        $pengawas = $this->pengawas();

        $response = $this->actingAs($pengawas)
            ->post($this->rute('pengawas.surat.store', $business), $this->dataSurat());

        $letter = WarningLetter::firstOrFail();
        $response->assertRedirect(route('pengawas.surat.show', $letter));

        $this->assertSame($incident->id, $letter->incident_id);
        $this->assertSame('2026-10', $letter->reportPeriod()?->key());
        $this->assertSame($business->id, $letter->business_id);
        $this->assertSame($pengawas->id, $letter->issued_by);
        $this->assertNull($letter->read_at);
        $this->assertMatchesRegularExpression('#^DLH/SP/2026/10/\d{4}$#', $letter->letter_number);

        Notification::assertSentTo($owner, WarningLetterNotification::class, 1);
    }

    public function test_satu_usaha_hanya_satu_surat_per_periode(): void
    {
        Notification::fake();
        [, $business] = $this->pelanggaran();
        $pengawas = $this->pengawas();
        $this->actingAs($pengawas)->post($this->rute('pengawas.surat.store', $business), $this->dataSurat());
        $letter = WarningLetter::firstOrFail();

        $this->actingAs($pengawas)
            ->post($this->rute('pengawas.surat.store', $business), $this->dataSurat(['type' => 'recommendation']))
            ->assertRedirect(route('pengawas.surat.show', $letter));
        $this->actingAs($pengawas)
            ->get($this->rute('pengawas.surat.create', $business))
            ->assertRedirect(route('pengawas.surat.show', $letter));
        $this->actingAs($pengawas)->get(route('pengawas.pelanggaran.index'))
            ->assertSee('Sudah terbit')
            ->assertDontSee('Terbitkan surat');

        $this->assertDatabaseCount('warning_letters', 1);
        Notification::assertCount(1);
    }

    public function test_surat_bulanan_merujuk_pelanggaran_pertama_pada_bulan_itu(): void
    {
        Notification::fake();
        [, $business, $incident] = $this->pelanggaran();
        $this->insiden($incident->device, '2026-09-30 23:59:59', ['status' => 'resolved', 'resolved_at' => '2026-09-30 23:59:59']);
        $pertama = $this->insiden($incident->device, '2026-10-03 07:00:00');

        $this->actingAs($this->pengawas())
            ->post($this->rute('pengawas.surat.store', $business), $this->dataSurat())
            ->assertRedirect();

        $this->assertSame($pertama->id, WarningLetter::firstOrFail()->incident_id);
    }

    public function test_surat_per_kejadian_lama_tetap_tampil_dan_tidak_menghalangi_surat_bulanan(): void
    {
        Notification::fake();
        [$owner, $business, $incident] = $this->pelanggaran();
        $this->insiden($incident->device, '2026-10-21 14:30:00', ['parameter' => 'tds']);
        // Terbit setelah bulan insidennya berakhir, tetapi nomornya format lama.
        $lama = WarningLetter::factory()->create([
            'incident_id' => $incident->id,
            'business_id' => $business->id,
            'created_at' => '2026-11-05 09:00:00',
        ]);
        $pengawas = $this->pengawas();

        $this->assertMatchesRegularExpression('#^DLH/SP/2026/\d{4}$#', $lama->fresh()->letter_number);
        $this->assertNull($lama->fresh()->reportPeriod());

        foreach ([[$pengawas, 'pengawas.surat.show'], [$owner, 'usaha.surat.show']] as [$user, $rute]) {
            $this->actingAs($user)->get(route($rute, $lama))
                ->assertOk()
                ->assertSee('Dasar pelanggaran')
                ->assertDontSee('Jangka waktu laporan')
                ->assertDontSee('2 pelanggaran');
        }

        $this->actingAs($owner)->get(route('usaha.surat.index'))
            ->assertSee('parameter ph')
            ->assertDontSee('Laporan Oktober 2026');

        $this->actingAs($pengawas)->get(route('pengawas.pelanggaran.index'))
            ->assertSee('Terbitkan surat')
            ->assertDontSee('Sudah terbit');
        $this->actingAs($pengawas)->get($this->rute('pengawas.surat.create', $business))->assertOk();
        $this->actingAs($pengawas)
            ->post($this->rute('pengawas.surat.store', $business), $this->dataSurat())
            ->assertRedirect();

        $this->assertDatabaseCount('warning_letters', 2);
        Notification::assertCount(1);
    }

    public function test_pelanggaran_belum_selesai_berlanjut_ke_bulan_berikutnya_dan_bisa_disurati(): void
    {
        Notification::fake();
        [, $business, $incident] = $this->pelanggaran('Warung Bu Sari', '2026-09-10 08:00:00');
        $pengawas = $this->pengawas();

        $this->actingAs($pengawas)->get(route('pengawas.pelanggaran.index'))
            ->assertSee('Terbitkan surat')
            ->assertViewHas('businesses', fn ($rows) => $rows->total() === 1
                && $rows->first()->violations_count === 1
                && $rows->first()->critical_count === 1)
            ->assertViewHas('currentCount', 1);
        $this->actingAs($pengawas)->get($this->rute('pengawas.surat.create', $business))
            ->assertOk()
            ->assertSee('Berlanjut dari bulan sebelumnya');
        $this->actingAs($pengawas)->get($this->rute('pengawas.surat.create', $business, '2026-09'))
            ->assertOk()
            ->assertDontSee('Berlanjut dari bulan sebelumnya');

        // Surat September dan Oktober merujuk insiden yang sama, tetapi periodenya berbeda.
        foreach (['2026-09', '2026-10'] as $bulan) {
            $this->actingAs($pengawas)
                ->post($this->rute('pengawas.surat.store', $business, $bulan), $this->dataSurat())
                ->assertRedirect();
        }

        $letters = WarningLetter::orderBy('id')->get();
        $this->assertSame([$incident->id, $incident->id], $letters->pluck('incident_id')->all());
        $this->assertSame(['2026-09', '2026-10'], $letters->map(fn ($letter) => $letter->reportPeriod()?->key())->all());
        $this->assertMatchesRegularExpression('#^DLH/SP/2026/10/\d{4}$#', $letters->last()->letter_number);

        $this->actingAs($pengawas)->get(route('pengawas.surat.show', $letters->last()))
            ->assertSee('1–31 Oktober 2026')
            ->assertSee('Berlanjut dari bulan sebelumnya');
    }

    public function test_pelanggaran_yang_selesai_sebelum_bulan_dimulai_tidak_ikut(): void
    {
        $this->pelanggaran('Warung Beres', '2026-09-10 08:00:00')[2]
            ->update(['status' => 'resolved', 'resolved_at' => '2026-09-30 23:59:59']);
        $business = Business::where('name', 'Warung Beres')->firstOrFail();
        $pengawas = $this->pengawas();

        $this->actingAs($pengawas)->get(route('pengawas.pelanggaran.index'))
            ->assertViewHas('businesses', fn ($rows) => $rows->total() === 0);
        $this->actingAs($pengawas)->get($this->rute('pengawas.surat.create', $business))->assertNotFound();
        $this->actingAs($pengawas)->post($this->rute('pengawas.surat.store', $business), $this->dataSurat())->assertNotFound();
    }

    public function test_pelanggaran_yang_selesai_pada_atau_setelah_bulan_itu_tetap_ikut(): void
    {
        [, $business, $incident] = $this->pelanggaran('Warung Bu Sari', '2026-09-10 08:00:00');
        $incident->update(['status' => 'resolved', 'resolved_at' => '2026-10-01 00:00:00']);
        $belakangan = $this->insiden($incident->device, '2026-09-11 08:00:00', ['status' => 'resolved', 'resolved_at' => '2026-11-03 08:00:00']);

        $this->actingAs($this->pengawas())
            ->get($this->rute('pengawas.surat.create', $business))
            ->assertOk()
            ->assertViewHas('violations', fn ($rows) => $rows->pluck('id')->all() === [$incident->id, $belakangan->id]);
    }

    public function test_surat_rekomendasi_memakai_nomor_rekomendasi(): void
    {
        Notification::fake();
        [, $business] = $this->pelanggaran();

        $this->actingAs($this->pengawas())
            ->post($this->rute('pengawas.surat.store', $business), $this->dataSurat(['type' => 'recommendation', 'follow_up_deadline' => null]))
            ->assertRedirect();

        $letter = WarningLetter::firstOrFail();
        $this->assertSame('recommendation', $letter->type);
        $this->assertNull($letter->follow_up_deadline);
        $this->assertMatchesRegularExpression('#^DLH/RK/2026/10/\d{4}$#', $letter->letter_number);
    }

    public function test_surat_tidak_valid_ditolak_dan_tidak_mengirim_notifikasi(): void
    {
        Notification::fake();
        [, $business] = $this->pelanggaran();

        $this->actingAs($this->pengawas())
            ->from($this->rute('pengawas.surat.create', $business))
            ->post($this->rute('pengawas.surat.store', $business), [
                'type' => 'ancaman',
                'subject' => '',
                'body' => 'terlalu pendek',
                'follow_up_deadline' => now()->subDay()->toDateString(),
            ])
            ->assertRedirect($this->rute('pengawas.surat.create', $business))
            ->assertSessionHasErrors(['type', 'subject', 'body', 'follow_up_deadline']);

        $this->assertDatabaseCount('warning_letters', 0);
        Notification::assertNothingSent();
    }

    public function test_usaha_yang_tidak_ada_memberi_404(): void
    {
        $this->actingAs($this->pengawas())
            ->get(route('pengawas.surat.create', ['business' => 9999, 'period' => '2026-10']))
            ->assertNotFound();
    }

    public function test_surat_bulanan_menampilkan_jangka_waktu_dan_semua_pelanggaran(): void
    {
        [$owner, $business, $incident] = $this->pelanggaran();
        $this->insiden($incident->device, '2026-10-21 14:30:00', ['parameter' => 'tds', 'value' => 1500]);
        $business->update(['address' => 'Jalan Merdeka 12']);
        $letter = WarningLetter::factory()->monthly($business, '2026-10')->create();

        foreach ([[$this->pengawas(), 'pengawas.surat.show'], [$owner, 'usaha.surat.show']] as [$user, $rute]) {
            $this->actingAs($user)->get(route($rute, $letter))
                ->assertOk()
                ->assertSee('1–31 Oktober 2026')
                ->assertSee('2 pelanggaran')
                ->assertSee('10,50')
                ->assertSee('1.500,00')
                ->assertSee('Jalan Merdeka 12');
        }

        $this->actingAs($owner)->get(route('usaha.surat.index'))->assertSee('Laporan Oktober 2026');
        $this->actingAs($this->pengawas())->get(route('pengawas.surat.index'))->assertSee('Oktober 2026');
    }

    public function test_pengawas_melihat_daftar_dan_detail_surat_terbit(): void
    {
        [, $business, $incident] = $this->pelanggaran('Warung Bu Sari');
        $letter = WarningLetter::factory()->create([
            'incident_id' => $incident->id,
            'business_id' => $business->id,
            'subject' => 'Perbaiki pengolahan limbah cair',
        ]);
        $pengawas = $this->pengawas();

        $this->actingAs($pengawas)->get(route('pengawas.surat.index'))
            ->assertOk()
            ->assertSee('Perbaiki pengolahan limbah cair')
            ->assertSee($letter->letter_number);

        $this->actingAs($pengawas)->get(route('pengawas.surat.show', $letter))
            ->assertOk()
            ->assertSee('Perbaiki pengolahan limbah cair')
            ->assertSee('Warung Bu Sari');
    }

    public function test_daftar_surat_pengawas_kosong_menjelaskan_cara_menerbitkan(): void
    {
        $this->actingAs($this->pengawas())
            ->get(route('pengawas.surat.index'))
            ->assertOk()
            ->assertSee('Belum ada surat yang diterbitkan');
    }

    public function test_pemilik_membuka_surat_miliknya_dan_surat_ditandai_dibaca(): void
    {
        [$owner, $business, $incident] = $this->pelanggaran();
        $letter = WarningLetter::factory()->create([
            'incident_id' => $incident->id,
            'business_id' => $business->id,
            'subject' => 'Perbaiki pengolahan limbah cair',
        ]);

        $this->actingAs($owner)->get(route('usaha.surat.show', $letter))
            ->assertOk()
            ->assertSee('Perbaiki pengolahan limbah cair');

        $this->assertNotNull($letter->fresh()->read_at);
    }

    public function test_pemilik_tidak_bisa_membuka_surat_usaha_lain(): void
    {
        [, $businessA, $incidentA] = $this->pelanggaran('Warung A');
        [$ownerB] = $this->pelanggaran('Warung B');
        $letter = WarningLetter::factory()->create(['incident_id' => $incidentA->id, 'business_id' => $businessA->id]);

        $this->actingAs($ownerB)->get(route('usaha.surat.show', $letter))->assertForbidden();
        $this->assertNull($letter->fresh()->read_at);
    }

    public function test_daftar_surat_pemilik_hanya_memuat_surat_miliknya(): void
    {
        [$ownerA, $businessA, $incidentA] = $this->pelanggaran('Warung A');
        [, $businessB, $incidentB] = $this->pelanggaran('Warung B');
        WarningLetter::factory()->create(['incident_id' => $incidentA->id, 'business_id' => $businessA->id, 'subject' => 'Surat untuk A']);
        WarningLetter::factory()->create(['incident_id' => $incidentB->id, 'business_id' => $businessB->id, 'subject' => 'Surat untuk B']);

        $this->actingAs($ownerA)->get(route('usaha.surat.index'))
            ->assertOk()
            ->assertSee('Surat untuk A')
            ->assertDontSee('Surat untuk B');
    }

    public function test_daftar_surat_pemilik_kosong_menjelaskan_artinya(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);

        $this->actingAs($owner)->get(route('usaha.surat.index'))
            ->assertOk()
            ->assertSee('Belum ada surat dari pengawas');
    }

    public function test_notifikasi_surat_tampil_di_halaman_notifikasi_pemilik_dengan_tautan_surat(): void
    {
        [$owner, $business] = $this->pelanggaran();

        $this->actingAs($this->pengawas())
            ->post($this->rute('pengawas.surat.store', $business), $this->dataSurat(['subject' => 'Perbaiki pengolahan limbah cair']));

        $letter = WarningLetter::firstOrFail();

        $this->actingAs($owner)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Surat dari pengawas')
            ->assertSee('Perbaiki pengolahan limbah cair')
            ->assertSee('Oktober 2026')
            ->assertSee('Buka surat')
            ->assertSee(route('usaha.surat.show', $letter), false);
    }

    public function test_pengawas_tidak_bisa_membuka_halaman_surat_pemilik(): void
    {
        [, $business, $incident] = $this->pelanggaran();
        $letter = WarningLetter::factory()->create(['incident_id' => $incident->id, 'business_id' => $business->id]);

        $this->actingAs($this->pengawas())->get(route('usaha.surat.show', $letter))->assertForbidden();
    }
}
