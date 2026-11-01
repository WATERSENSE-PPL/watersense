<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Events\SensorDataReceived;
use App\Models\Business;
use App\Models\Device;
use App\Models\SensorData;
use App\Models\User;
use App\Notifications\AnomalyWarningNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SensorDataApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_valid_tersimpan_dan_mendapat_201(): void
    {
        $device = Device::factory()->create();

        $response = $this->withToken($device->issueApiToken())
            ->post('/api/sensor-data', $this->dataValid());

        $response->assertCreated()->assertJsonStructure(['id', 'recorded_at']);

        $this->assertDatabaseHas('sensor_data', [
            'id' => $response->json('id'),
            'device_id' => $device->id,
            'ph' => 7.2,
            'turbidity' => 12.5,
            'tds' => 450,
            'temperature' => 28.4,
        ]);
    }

    public function test_tanpa_token_mendapat_401(): void
    {
        $this->post('/api/sensor-data', $this->dataValid())
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Token tidak valid.'])
            ->assertHeader('WWW-Authenticate', 'Bearer');

        $this->assertDatabaseCount('sensor_data', 0);
    }

    public function test_token_salah_mendapat_401(): void
    {
        Device::factory()->create()->issueApiToken();

        $this->withToken('wsd_salah')
            ->post('/api/sensor-data', $this->dataValid())
            ->assertUnauthorized();

        $this->assertDatabaseCount('sensor_data', 0);
    }

    public function test_token_lama_ditolak_setelah_dibuat_ulang(): void
    {
        $device = Device::factory()->create();
        $tokenLama = $device->issueApiToken();
        $device->issueApiToken();

        $this->withToken($tokenLama)
            ->post('/api/sensor-data', $this->dataValid())
            ->assertUnauthorized();
    }

    public function test_skema_selain_bearer_mendapat_401(): void
    {
        $token = Device::factory()->create()->issueApiToken();

        $this->withHeader('Authorization', 'Basic '.$token)
            ->post('/api/sensor-data', $this->dataValid())
            ->assertUnauthorized();
    }

    public function test_device_id_dari_token_bukan_dari_isi_request(): void
    {
        $device = Device::factory()->create();
        $lain = Device::factory()->create();

        $this->withToken($device->issueApiToken())
            ->post('/api/sensor-data', $this->dataValid(['device_id' => $lain->id]))
            ->assertCreated();

        $this->assertDatabaseHas('sensor_data', ['device_id' => $device->id]);
        $this->assertDatabaseMissing('sensor_data', ['device_id' => $lain->id]);
    }

    public function test_field_di_luar_kontrak_diabaikan(): void
    {
        $device = Device::factory()->create();

        $response = $this->withToken($device->issueApiToken())
            ->post('/api/sensor-data', $this->dataValid(['quality_status' => 'red']))
            ->assertCreated();

        $this->assertNull(SensorData::find($response->json('id'))->quality_status);
    }

    public function test_semua_parameter_kosong_mendapat_422(): void
    {
        $device = Device::factory()->create();

        $this->withToken($device->issueApiToken())
            ->postJson('/api/sensor-data', ['recorded_at' => '2026-10-01T10:00:00+07:00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ph', 'turbidity', 'tds', 'temperature']);

        $this->assertDatabaseCount('sensor_data', 0);
    }

    #[DataProvider('nilaiTidakValid')]
    public function test_nilai_tidak_valid_mendapat_422(string $field, mixed $nilai): void
    {
        $device = Device::factory()->create();

        $this->withToken($device->issueApiToken())
            ->postJson('/api/sensor-data', $this->dataValid([$field => $nilai]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('sensor_data', 0);
    }

    public static function nilaiTidakValid(): array
    {
        return [
            'ph bukan angka' => ['ph', 'asam'],
            'ph terlalu rendah' => ['ph', -0.1],
            'ph terlalu tinggi' => ['ph', 14.1],
            'turbidity negatif' => ['turbidity', -1],
            'turbidity melewati kolom' => ['turbidity', 100000000],
            'tds negatif' => ['tds', -1],
            'tds melewati kolom' => ['tds', 100000000],
            'suhu terlalu rendah' => ['temperature', -10.1],
            'suhu terlalu tinggi' => ['temperature', 100.1],
            'waktu bukan tanggal' => ['recorded_at', 'kemarin sore?'],
        ];
    }

    public function test_sebagian_parameter_diterima(): void
    {
        $device = Device::factory()->create();

        $this->withToken($device->issueApiToken())
            ->post('/api/sensor-data', ['tds' => 450])
            ->assertCreated();

        $this->assertDatabaseHas('sensor_data', ['device_id' => $device->id, 'ph' => null, 'tds' => 450]);
    }

    public function test_recorded_at_kosong_memakai_waktu_server(): void
    {
        Carbon::setTestNow('2026-10-15 09:30:00');
        $device = Device::factory()->create();

        $this->withToken($device->issueApiToken())
            ->post('/api/sensor-data', ['ph' => 7.2])
            ->assertCreated();

        $this->assertDatabaseHas('sensor_data', ['device_id' => $device->id, 'recorded_at' => '2026-10-15 09:30:00']);
    }

    public function test_recorded_at_masa_depan_mendapat_422(): void
    {
        $token = Device::factory()->create()->issueApiToken();

        $this->withToken($token)
            ->postJson('/api/sensor-data', $this->dataValid(['recorded_at' => now()->addMinutes(6)->toIso8601String()]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('recorded_at');

        $this->withToken($token)
            ->postJson('/api/sensor-data', $this->dataValid(['recorded_at' => now()->addMinutes(4)->toIso8601String()]))
            ->assertCreated();
    }

    public function test_recorded_at_dengan_offset_dikonversi_ke_zona_aplikasi(): void
    {
        $device = Device::factory()->create();

        $this->withToken($device->issueApiToken())
            ->post('/api/sensor-data', $this->dataValid(['recorded_at' => '2026-10-01T03:00:00+00:00']))
            ->assertCreated()
            ->assertJsonPath('recorded_at', '2026-10-01T10:00:00+07:00');

        $this->assertDatabaseHas('sensor_data', ['device_id' => $device->id, 'recorded_at' => '2026-10-01 10:00:00']);
    }

    public function test_kesalahan_tetap_json_tanpa_header_accept(): void
    {
        $token = Device::factory()->create()->issueApiToken();

        $this->withToken($token)
            ->post('/api/sensor-data', [])
            ->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonValidationErrors('ph');
    }

    public function test_event_dipicu_setelah_data_tersimpan(): void
    {
        Event::fake([SensorDataReceived::class]);
        $device = Device::factory()->create();

        $response = $this->withToken($device->issueApiToken())
            ->post('/api/sensor-data', $this->dataValid())
            ->assertCreated();

        Event::assertDispatched(
            SensorDataReceived::class,
            fn (SensorDataReceived $event) => $event->sensorData->id === $response->json('id'),
        );
    }

    public function test_anomali_membuat_insiden_dan_notifikasi_pemilik(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $pemilikLain = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $device = Device::factory()->create(['business_id' => $business->id]);

        $this->withToken($device->issueApiToken())
            ->post('/api/sensor-data', $this->dataValid(['ph' => 10.5]))
            ->assertCreated();

        $this->assertDatabaseHas('incidents', [
            'device_id' => $device->id,
            'business_id' => $business->id,
            'parameter' => 'ph',
            'severity' => 'critical',
        ]);
        Notification::assertSentTo($owner, AnomalyWarningNotification::class);
        Notification::assertNotSentTo($pemilikLain, AnomalyWarningNotification::class);
    }

    public function test_data_normal_tidak_membuat_insiden(): void
    {
        Notification::fake();
        $device = Device::factory()->create();

        $this->withToken($device->issueApiToken())
            ->post('/api/sensor-data', $this->dataValid())
            ->assertCreated();

        $this->assertDatabaseCount('incidents', 0);
        Notification::assertNothingSent();
    }

    public function test_last_seen_dan_status_diperbarui(): void
    {
        Carbon::setTestNow('2026-10-15 09:30:00');
        $device = Device::factory()->create(['status' => 'offline', 'last_seen_at' => null]);

        $this->withToken($device->issueApiToken())
            ->post('/api/sensor-data', $this->dataValid())
            ->assertCreated();

        $device->refresh();

        $this->assertSame('online', $device->status);
        $this->assertSame('2026-10-15 09:30:00', $device->last_seen_at->format('Y-m-d H:i:s'));
    }

    public function test_perangkat_error_kembali_online(): void
    {
        $device = Device::factory()->create(['status' => 'error']);

        $this->withToken($device->issueApiToken())
            ->post('/api/sensor-data', $this->dataValid())
            ->assertCreated();

        $this->assertSame('online', $device->fresh()->status);
    }

    public function test_data_tidak_valid_tidak_mengubah_apa_pun(): void
    {
        Event::fake([SensorDataReceived::class]);
        $device = Device::factory()->create(['status' => 'offline', 'last_seen_at' => null]);

        $this->withToken($device->issueApiToken())
            ->post('/api/sensor-data', $this->dataValid(['ph' => 99]))
            ->assertUnprocessable();

        $device->refresh();

        $this->assertSame('offline', $device->status);
        $this->assertNull($device->last_seen_at);
        $this->assertDatabaseCount('sensor_data', 0);
        Event::assertNotDispatched(SensorDataReceived::class);
    }

    public function test_kelebihan_permintaan_mendapat_429(): void
    {
        $token = Device::factory()->create()->issueApiToken();

        foreach (range(1, 60) as $kiriman) {
            $this->withToken($token)->post('/api/sensor-data', ['ph' => 7.2])->assertCreated();
        }

        $this->withToken($token)
            ->post('/api/sensor-data', ['ph' => 7.2])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertHeader('Content-Type', 'application/json');

        $this->assertDatabaseCount('sensor_data', 60);
    }

    public function test_batas_permintaan_dihitung_per_perangkat(): void
    {
        $tokenPenuh = Device::factory()->create()->issueApiToken();
        $tokenLain = Device::factory()->create()->issueApiToken();

        foreach (range(1, 60) as $kiriman) {
            $this->withToken($tokenPenuh)->post('/api/sensor-data', ['ph' => 7.2]);
        }

        $this->withToken($tokenPenuh)->post('/api/sensor-data', ['ph' => 7.2])->assertTooManyRequests();
        $this->withToken($tokenLain)->post('/api/sensor-data', ['ph' => 7.2])->assertCreated();
    }

    private function dataValid(array $ubah = []): array
    {
        return [
            'ph' => 7.2,
            'turbidity' => 12.5,
            'tds' => 450,
            'temperature' => 28.4,
            'recorded_at' => '2026-10-01T10:00:00+07:00',
            ...$ubah,
        ];
    }
}
