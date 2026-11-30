<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\LabData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * WAT-26: Pelaku usaha kuliner dapat melihat laporan kepatuhan baku mutu
 * lingkungan agar mengetahui dengan pasti kinerja pengolahan limbah usahanya.
 *
 * Ditulis lebih dulu (TDD) sebelum fiturnya ada.
 */
class ComplianceReportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $this->business = Business::factory()->create(['owner_id' => $this->owner->id, 'name' => 'Warung Sedap']);
    }

    private function treated(array $overrides = [], ?Business $business = null): LabData
    {
        return LabData::factory()->create(array_merge([
            'business_id' => ($business ?? $this->business)->id,
            'waste_type' => 'treated',
            'ph' => 7.0, 'bod' => 20, 'cod' => 80, 'tss' => 25, 'oil_grease' => 3,
            'sampled_at' => now()->toDateString(),
        ], $overrides));
    }

    private function openReport(array $query = [])
    {
        return $this->actingAs($this->owner)->get(route('usaha.laporan-kepatuhan.index', $query));
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('usaha.laporan-kepatuhan.index'))->assertRedirect(route('login'));
    }

    public function test_teknisi_dan_pengawas_tidak_boleh_membuka_laporan(): void
    {
        foreach ([Role::TeknisiOperasional, Role::PengawasKawasan] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('usaha.laporan-kepatuhan.index'))
                ->assertForbidden();
        }
    }

    public function test_pelaku_usaha_melihat_halaman_laporan(): void
    {
        $this->openReport()
            ->assertOk()
            ->assertSee('Laporan Kepatuhan Baku Mutu')
            ->assertSee('Warung Sedap');
    }

    public function test_tanpa_sampel_olahan_menampilkan_keadaan_kosong(): void
    {
        $this->openReport()
            ->assertOk()
            ->assertSee('Belum ada hasil uji lab')
            ->assertDontSee('Memenuhi baku mutu');
    }

    public function test_semua_parameter_sesuai_baku_mutu_dinyatakan_memenuhi(): void
    {
        $this->treated();

        $this->openReport()
            ->assertOk()
            ->assertSee('Memenuhi baku mutu')
            ->assertDontSee('Tidak memenuhi baku mutu')
            ->assertSee('100%');
    }

    public function test_parameter_melebihi_baku_mutu_dinyatakan_tidak_memenuhi_beserta_rinciannya(): void
    {
        $this->treated(['bod' => 45.5]);

        $this->openReport()
            ->assertOk()
            ->assertSee('Tidak memenuhi baku mutu')
            ->assertSee('BOD')
            ->assertSee('45,50')
            ->assertSee('Melebihi');
    }

    public function test_nilai_tepat_di_batas_masih_memenuhi(): void
    {
        $this->treated(['bod' => 30, 'cod' => 100, 'tss' => 30, 'oil_grease' => 5, 'ph' => 9.0]);

        $this->openReport()
            ->assertSee('Memenuhi baku mutu')
            ->assertDontSee('Tidak memenuhi baku mutu');
    }

    public function test_ph_di_bawah_batas_minimum_tidak_memenuhi(): void
    {
        $this->treated(['ph' => 5.4]);

        $this->openReport()
            ->assertSee('Tidak memenuhi baku mutu')
            ->assertSee('pH');
    }

    public function test_sampel_mentah_tidak_ikut_dinilai_kepatuhan(): void
    {
        $this->treated();
        LabData::factory()->create([
            'business_id' => $this->business->id,
            'waste_type' => 'raw',
            'bod' => 400, 'cod' => 900, 'tss' => 300, 'oil_grease' => 60,
            'sampled_at' => now()->toDateString(),
        ]);

        $this->openReport()
            ->assertSee('Memenuhi baku mutu')
            ->assertDontSee('Tidak memenuhi baku mutu');
    }

    public function test_persentase_kepatuhan_dihitung_dari_sampel_dalam_periode(): void
    {
        $this->treated(['sampled_at' => now()->subDays(1)->toDateString()]);
        $this->treated(['sampled_at' => now()->subDays(2)->toDateString()]);
        $this->treated(['sampled_at' => now()->subDays(3)->toDateString()]);
        $this->treated(['sampled_at' => now()->subDays(4)->toDateString(), 'cod' => 250]);

        $this->openReport()->assertOk()->assertSee('75%');
    }

    public function test_sampel_lebih_lama_dari_periode_tidak_dihitung_dan_bisa_diperluas(): void
    {
        $this->treated(['sampled_at' => now()->subDays(45)->toDateString(), 'cod' => 250]);

        $this->openReport()->assertSee('Belum ada hasil uji lab');
        $this->openReport(['periode' => 90])
            ->assertDontSee('Belum ada hasil uji lab')
            ->assertSee('Tidak memenuhi baku mutu');
    }

    public function test_periode_tidak_valid_ditolak(): void
    {
        $this->openReport(['periode' => 5])->assertSessionHasErrors('periode');
    }

    public function test_data_usaha_milik_orang_lain_tidak_tampil(): void
    {
        $other = Business::factory()->create(['name' => 'Kedai Rahasia']);
        $this->treated(['bod' => 99], $other);

        $this->openReport()
            ->assertOk()
            ->assertDontSee('Kedai Rahasia')
            ->assertSee('Belum ada hasil uji lab');
    }

    public function test_memilih_usaha_milik_orang_lain_ditolak(): void
    {
        $other = Business::factory()->create();

        $this->openReport(['usaha' => $other->id])->assertSessionHasErrors('usaha');
    }

    public function test_pemilik_beberapa_usaha_bisa_memilih_usaha(): void
    {
        $second = Business::factory()->create(['owner_id' => $this->owner->id, 'name' => 'Bakso Maju']);
        $this->treated(['bod' => 99], $second);

        $this->openReport(['usaha' => $second->id])
            ->assertSee('Bakso Maju')
            ->assertSee('Tidak memenuhi baku mutu');
    }

    public function test_efisiensi_pengolahan_dihitung_dari_sampel_mentah_dan_olahan_pada_tahap_dan_tanggal_sama(): void
    {
        $date = now()->subDay()->toDateString();
        LabData::factory()->create([
            'business_id' => $this->business->id, 'waste_type' => 'raw', 'process_stage' => 'pemisahan',
            'sampled_at' => $date, 'bod' => 150, 'cod' => 320, 'tss' => 55, 'oil_grease' => 20,
        ]);
        $this->treated(['process_stage' => 'pemisahan', 'sampled_at' => $date, 'bod' => 20]);

        $this->openReport()->assertSee('Efisiensi pengolahan')->assertSee('86,7%');
    }

    public function test_tanpa_pasangan_sampel_efisiensi_tidak_ditampilkan_sebagai_angka(): void
    {
        $this->treated();

        $this->openReport()->assertSee('Efisiensi belum dapat dihitung');
    }

    public function test_tautan_laporan_ada_di_navigasi_pelaku_usaha(): void
    {
        $this->actingAs($this->owner)
            ->get(route('usaha.dashboard'))
            ->assertSee(route('usaha.laporan-kepatuhan.index'), false);
    }
}
