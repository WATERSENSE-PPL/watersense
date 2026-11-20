<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\Incident;
use App\Models\User;
use App\Models\WarningLetter;
use App\Notifications\WarningLetterNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WarningLetterTest extends TestCase
{
    use RefreshDatabase;

    private function pengawas(): User
    {
        return User::factory()->create(['role' => Role::PengawasKawasan]);
    }

    /** @return array{0: User, 1: Business, 2: Incident} */
    private function pelanggaran(string $namaUsaha = 'Warung Bu Sari'): array
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id, 'name' => $namaUsaha]);
        $device = Device::factory()->create(['business_id' => $business->id, 'device_code' => 'WS-'.strtoupper(substr(md5($namaUsaha), 0, 4))]);
        $incident = Incident::factory()->create([
            'device_id' => $device->id,
            'parameter' => 'ph',
            'value' => 10.5,
            'threshold' => 8.5,
            'severity' => 'critical',
        ]);

        return [$owner, $business, $incident];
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

    public function test_pengawas_melihat_daftar_pelanggaran_baku_mutu(): void
    {
        [, , $incident] = $this->pelanggaran('Warung Bu Sari');

        $this->actingAs($this->pengawas())
            ->get(route('pengawas.pelanggaran.index'))
            ->assertOk()
            ->assertSee('Warung Bu Sari')
            ->assertSee($incident->device->device_code)
            ->assertSee('Terbitkan surat');
    }

    public function test_daftar_pelanggaran_kosong_menjelaskan_penyebab(): void
    {
        $this->actingAs($this->pengawas())
            ->get(route('pengawas.pelanggaran.index'))
            ->assertOk()
            ->assertSee('Belum ada pelanggaran baku mutu');
    }

    public function test_role_selain_pengawas_tidak_bisa_menerbitkan_surat(): void
    {
        [, , $incident] = $this->pelanggaran();

        foreach ([Role::PelakuUsaha, Role::Teknisi, Role::TeknisiOperasional] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('pengawas.pelanggaran.index'))->assertForbidden();
            $this->actingAs($user)->get(route('pengawas.surat.create', $incident))->assertForbidden();
            $this->actingAs($user)->post(route('pengawas.surat.store', $incident), $this->dataSurat())->assertForbidden();
        }

        $this->assertDatabaseCount('warning_letters', 0);
    }

    public function test_form_surat_menampilkan_ringkasan_pelanggaran(): void
    {
        [, , $incident] = $this->pelanggaran('Kedai Mawar');

        $this->actingAs($this->pengawas())
            ->get(route('pengawas.surat.create', $incident))
            ->assertOk()
            ->assertSee('Kedai Mawar')
            ->assertSee('10,50')
            ->assertSee('Surat peringatan')
            ->assertSee('Surat rekomendasi');
    }

    public function test_pengawas_menerbitkan_surat_peringatan_dan_pemilik_dinotifikasi(): void
    {
        Notification::fake();
        [$owner, $business, $incident] = $this->pelanggaran();
        $pengawas = $this->pengawas();

        $response = $this->actingAs($pengawas)
            ->post(route('pengawas.surat.store', $incident), $this->dataSurat());

        $letter = WarningLetter::firstOrFail();
        $response->assertRedirect(route('pengawas.surat.show', $letter));

        $this->assertSame($incident->id, $letter->incident_id);
        $this->assertSame($business->id, $letter->business_id);
        $this->assertSame($pengawas->id, $letter->issued_by);
        $this->assertSame('warning', $letter->type);
        $this->assertNull($letter->read_at);
        $this->assertMatchesRegularExpression('#^DLH/SP/\d{4}/\d{4}$#', $letter->letter_number);

        Notification::assertSentTo($owner, WarningLetterNotification::class, 1);
    }

    public function test_surat_rekomendasi_memakai_nomor_rekomendasi(): void
    {
        Notification::fake();
        [, , $incident] = $this->pelanggaran();

        $this->actingAs($this->pengawas())
            ->post(route('pengawas.surat.store', $incident), $this->dataSurat(['type' => 'recommendation', 'follow_up_deadline' => null]))
            ->assertRedirect();

        $letter = WarningLetter::firstOrFail();
        $this->assertSame('recommendation', $letter->type);
        $this->assertNull($letter->follow_up_deadline);
        $this->assertMatchesRegularExpression('#^DLH/RK/\d{4}/\d{4}$#', $letter->letter_number);
    }

    public function test_surat_tidak_valid_ditolak_dan_tidak_mengirim_notifikasi(): void
    {
        Notification::fake();
        [, , $incident] = $this->pelanggaran();

        $this->actingAs($this->pengawas())
            ->from(route('pengawas.surat.create', $incident))
            ->post(route('pengawas.surat.store', $incident), [
                'type' => 'ancaman',
                'subject' => '',
                'body' => 'terlalu pendek',
                'follow_up_deadline' => now()->subDay()->toDateString(),
            ])
            ->assertRedirect(route('pengawas.surat.create', $incident))
            ->assertSessionHasErrors(['type', 'subject', 'body', 'follow_up_deadline']);

        $this->assertDatabaseCount('warning_letters', 0);
        Notification::assertNothingSent();
    }

    public function test_pelanggaran_yang_tidak_ada_memberi_404(): void
    {
        $this->actingAs($this->pengawas())
            ->get(route('pengawas.surat.create', 9999))
            ->assertNotFound();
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
        [$owner, , $incident] = $this->pelanggaran();

        $this->actingAs($this->pengawas())
            ->post(route('pengawas.surat.store', $incident), $this->dataSurat(['subject' => 'Perbaiki pengolahan limbah cair']));

        $letter = WarningLetter::firstOrFail();

        $this->actingAs($owner)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Surat dari pengawas')
            ->assertSee('Perbaiki pengolahan limbah cair')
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
