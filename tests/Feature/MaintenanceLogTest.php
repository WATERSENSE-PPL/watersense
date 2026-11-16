<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\Incident;
use App\Models\MaintenanceLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceLogTest extends TestCase
{
    use RefreshDatabase;

    private function teknisiOps(): User
    {
        return User::factory()->create(['role' => Role::TeknisiOperasional]);
    }

    private function perangkat(string $kode = 'WS-RIWAYAT-01'): Device
    {
        return Device::factory()->create([
            'business_id' => Business::factory(),
            'device_code' => $kode,
        ]);
    }

    private function dataPerbaikan(Device $device, array $override = []): array
    {
        return array_merge([
            'device_id' => $device->id,
            'performed_at' => now()->toDateString(),
            'action' => 'Ganti probe pH dan kalibrasi ulang',
            'details' => 'Probe lama berkarat, diganti baru lalu dikalibrasi dengan larutan buffer pH 7 dan 4.',
            'result' => 'completed',
        ], $override);
    }

    public function test_riwayat_kosong_menjelaskan_cara_mencatat(): void
    {
        $this->actingAs($this->teknisiOps())
            ->get(route('teknisi.riwayat.index'))
            ->assertOk()
            ->assertSee('Belum ada riwayat perawatan')
            ->assertSee('Catat perbaikan');
    }

    public function test_riwayat_menampilkan_catatan_perbaikan(): void
    {
        $device = $this->perangkat();
        $teknisi = $this->teknisiOps();
        MaintenanceLog::factory()->create([
            'device_id' => $device->id,
            'recorded_by' => $teknisi->id,
            'action' => 'Ganti probe pH dan kalibrasi ulang',
            'result' => 'needs_follow_up',
        ]);

        $this->actingAs($teknisi)
            ->get(route('teknisi.riwayat.index'))
            ->assertOk()
            ->assertSee('WS-RIWAYAT-01')
            ->assertSee('Ganti probe pH dan kalibrasi ulang')
            ->assertSee('Perlu tindak lanjut')
            ->assertSee($teknisi->name);
    }

    public function test_riwayat_bisa_disaring_per_perangkat(): void
    {
        $a = $this->perangkat('WS-A');
        $b = $this->perangkat('WS-B');
        MaintenanceLog::factory()->create(['device_id' => $a->id, 'action' => 'Servis perangkat A']);
        MaintenanceLog::factory()->create(['device_id' => $b->id, 'action' => 'Servis perangkat B']);

        $this->actingAs($this->teknisiOps())
            ->get(route('teknisi.riwayat.index', ['device' => $a->id]))
            ->assertOk()
            ->assertSee('Servis perangkat A')
            ->assertDontSee('Servis perangkat B');
    }

    public function test_penyaringan_tanpa_hasil_beda_dari_riwayat_kosong(): void
    {
        $a = $this->perangkat('WS-A');
        $b = $this->perangkat('WS-B');
        MaintenanceLog::factory()->create(['device_id' => $a->id]);

        $this->actingAs($this->teknisiOps())
            ->get(route('teknisi.riwayat.index', ['device' => $b->id]))
            ->assertOk()
            ->assertSee('Tidak ada riwayat untuk perangkat ini')
            ->assertDontSee('Belum ada riwayat perawatan');
    }

    public function test_role_selain_teknisi_operasional_tidak_bisa_mengakses(): void
    {
        $device = $this->perangkat();

        foreach ([Role::PelakuUsaha, Role::Teknisi, Role::PengawasKawasan] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('teknisi.riwayat.index'))->assertForbidden();
            $this->actingAs($user)->get(route('teknisi.riwayat.create'))->assertForbidden();
            $this->actingAs($user)->post(route('teknisi.riwayat.store'), $this->dataPerbaikan($device))->assertForbidden();
        }

        $this->assertDatabaseCount('maintenance_logs', 0);
    }

    public function test_form_mencatat_perbaikan_menampilkan_pilihan_perangkat_dan_hasil(): void
    {
        $this->perangkat('WS-RIWAYAT-01');

        $this->actingAs($this->teknisiOps())
            ->get(route('teknisi.riwayat.create'))
            ->assertOk()
            ->assertSee('WS-RIWAYAT-01')
            ->assertSee('Selesai')
            ->assertSee('Sebagian')
            ->assertSee('Perlu tindak lanjut');
    }

    public function test_form_dari_insiden_terisi_perangkat_dan_rujukan_insiden(): void
    {
        $device = $this->perangkat('WS-INSIDEN-01');
        $incident = Incident::factory()->create(['device_id' => $device->id, 'parameter' => 'ph']);

        $this->actingAs($this->teknisiOps())
            ->get(route('teknisi.riwayat.create', ['incident' => $incident->id]))
            ->assertOk()
            ->assertSee('Terkait insiden')
            ->assertSee('name="incident_id" value="'.$incident->id.'"', false);
    }

    public function test_teknisi_mencatat_hasil_perbaikan(): void
    {
        $device = $this->perangkat();
        $teknisi = $this->teknisiOps();

        $this->actingAs($teknisi)
            ->post(route('teknisi.riwayat.store'), $this->dataPerbaikan($device))
            ->assertRedirect(route('teknisi.riwayat.index', ['device' => $device->id]))
            ->assertSessionHas('status');

        $log = MaintenanceLog::firstOrFail();
        $this->assertSame($device->id, $log->device_id);
        $this->assertSame($teknisi->id, $log->recorded_by);
        $this->assertNull($log->incident_id);
        $this->assertSame('completed', $log->result);
        $this->assertSame('Ganti probe pH dan kalibrasi ulang', $log->action);
    }

    public function test_catatan_bisa_dihubungkan_ke_insiden_pada_perangkat_yang_sama(): void
    {
        $device = $this->perangkat();
        $incident = Incident::factory()->create(['device_id' => $device->id]);

        $this->actingAs($this->teknisiOps())
            ->post(route('teknisi.riwayat.store'), $this->dataPerbaikan($device, ['incident_id' => $incident->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame($incident->id, MaintenanceLog::firstOrFail()->incident_id);
    }

    public function test_insiden_dari_perangkat_lain_ditolak(): void
    {
        $device = $this->perangkat('WS-A');
        $other = $this->perangkat('WS-B');
        $incident = Incident::factory()->create(['device_id' => $other->id]);

        $this->actingAs($this->teknisiOps())
            ->from(route('teknisi.riwayat.create'))
            ->post(route('teknisi.riwayat.store'), $this->dataPerbaikan($device, ['incident_id' => $incident->id]))
            ->assertSessionHasErrors('incident_id');

        $this->assertDatabaseCount('maintenance_logs', 0);
    }

    public function test_data_tidak_valid_ditolak(): void
    {
        $device = $this->perangkat();

        $this->actingAs($this->teknisiOps())
            ->from(route('teknisi.riwayat.create'))
            ->post(route('teknisi.riwayat.store'), [
                'device_id' => 9999,
                'performed_at' => now()->addDay()->toDateString(),
                'action' => '',
                'details' => 'pendek',
                'result' => 'berhasil-banget',
            ])
            ->assertRedirect(route('teknisi.riwayat.create'))
            ->assertSessionHasErrors(['device_id', 'performed_at', 'action', 'details', 'result']);

        $this->assertDatabaseCount('maintenance_logs', 0);
    }

    public function test_halaman_insiden_menautkan_ke_pencatatan_perbaikan(): void
    {
        $device = $this->perangkat();
        $incident = Incident::factory()->create(['device_id' => $device->id, 'status' => 'in_progress']);

        $this->actingAs($this->teknisiOps())
            ->get(route('teknisi.insiden.show', $incident))
            ->assertOk()
            ->assertSee('Catat perbaikan')
            ->assertSee(route('teknisi.riwayat.create', ['incident' => $incident->id]), false);
    }

    public function test_dashboard_teknisi_operasional_punya_menu_riwayat_perawatan(): void
    {
        $this->actingAs($this->teknisiOps())
            ->get(route('teknisi.dashboard'))
            ->assertOk()
            ->assertSee('Riwayat Perawatan')
            ->assertSee(route('teknisi.riwayat.index'), false);
    }
}
