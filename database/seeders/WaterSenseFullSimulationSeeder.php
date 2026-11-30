<?php

namespace Database\Seeders;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Area;
use App\Models\Business;
use App\Models\Device;
use App\Models\Guide;
use App\Models\Incident;
use App\Models\LabData;
use App\Models\LabDataSchedule;
use App\Models\Maintenance;
use App\Models\MaintenanceLog;
use App\Models\SensorData;
use App\Models\Tank;
use App\Models\User;
use App\Models\WarningLetter;
use App\Notifications\WarningLetterNotification;
use App\Support\ReportPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Skenario lokal menyeluruh: php artisan migrate:fresh --seed --seeder=WaterSenseFullSimulationSeeder
 */
class WaterSenseFullSimulationSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->updateOrCreate(
            ['email' => 'hassan@watersense.test'],
            ['name' => 'Hassan Paris', 'password' => 'password', 'role' => Role::PelakuUsaha],
        );
        $technician = User::query()->updateOrCreate(
            ['email' => 'teknisiops@watersense.test'],
            ['name' => 'Teknisi Operasional Paris', 'password' => 'password', 'role' => Role::TeknisiOperasional],
        );
        $supervisor = User::query()->updateOrCreate(
            ['email' => 'pengawas@watersense.test'],
            ['name' => 'Pengawas Kawasan Paris', 'password' => 'password', 'role' => Role::PengawasKawasan],
        );

        $area = Area::query()->updateOrCreate(['name' => 'Kawasan Paris'], []);
        $area->supervisors()->sync([$supervisor->id]);

        $business = Business::query()->updateOrCreate(
            ['owner_id' => $owner->id, 'name' => 'Usaha Paris Hassan'],
            ['area_id' => $area->id, 'address' => 'Jalan Simulasi Paris No. 1'],
        );

        $tanks = [];
        foreach (InstallationPoint::cases() as $index => $point) {
            $tank = Tank::forPoint($business->id, $point);
            $tank->update([
                'name' => $point->label().' Paris Hassan',
                'sequence' => $index + 1,
                'location' => 'IPAL Paris Hassan',
                'capacity_liters' => 1000 * ($index + 1),
                'status' => 'active',
            ]);
            $tanks[$point->value] = $tank;
        }

        $inlet = $this->device(
            $business,
            $tanks[InstallationPoint::Inlet->value],
            'DEVICE-PARIS-HASSAN-INLET',
            'device-paris-hassan-inlet',
            true,
        );
        $outlet = $this->device(
            $business,
            $tanks[InstallationPoint::Outlet->value],
            'DEVICE-PARIS-HASSAN-OUTLET',
            'device-paris-hassan-outlet',
            true,
        );
        $offline = $this->device(
            $business,
            $tanks[InstallationPoint::Treatment->value],
            'DEVICE-PARIS-HASSAN-OFFLINE',
            'device-paris-hassan-offline',
            false,
        );

        $inlet->sensorData()->delete();
        $outlet->sensorData()->delete();
        $offline->sensorData()->delete();

        $inletReading = $inlet->sensorData()->create([
            'ph' => 6.8,
            'turbidity' => 32,
            'tds' => 850,
            'temperature' => 28.5,
            'ec' => 1700,
            'recorded_at' => now()->subMinutes(2),
        ]);
        $outletReading = $outlet->sensorData()->create([
            'ph' => 9.8,
            'turbidity' => 62,
            'tds' => 2100,
            'temperature' => 30,
            'ec' => 4200,
            'recorded_at' => now()->subMinute(),
        ]);

        $openIncident = Incident::query()->updateOrCreate(
            ['device_id' => $outlet->id, 'parameter' => 'ph', 'value' => 9.8],
            [
                'business_id' => $business->id,
                'sensor_data_id' => $outletReading->id,
                'threshold' => 8.5,
                'severity' => 'critical',
                'status' => 'open',
            ],
        );

        $period = ReportPeriod::lastClosed();
        $violationDate = $period->start->copy()->addDays(10);
        $resolvedIncident = Incident::query()->updateOrCreate(
            ['device_id' => $outlet->id, 'parameter' => 'turbidity', 'value' => 62],
            [
                'business_id' => $business->id,
                'sensor_data_id' => $outletReading->id,
                'threshold' => 50,
                'severity' => 'warning',
                'status' => 'resolved',
                'handled_by' => $technician->id,
                'acknowledged_at' => $violationDate->copy()->addDay(),
                'resolved_at' => $violationDate->copy()->addDays(2),
                'resolution_notes' => 'Pembersihan filter dan pemeriksaan ulang sensor.',
            ],
        );
        $resolvedIncident->forceFill([
            'created_at' => $violationDate,
            'updated_at' => $violationDate->copy()->addDays(2),
        ])->saveQuietly();

        $letter = WarningLetter::query()->updateOrCreate(
            ['incident_id' => $resolvedIncident->id],
            [
                'business_id' => $business->id,
                'issued_by' => $supervisor->id,
                'type' => WarningLetter::TYPE_RECOMMENDATION,
                'subject' => 'Tindak lanjut kualitas outlet Paris Hassan',
                'body' => 'Periksa proses pengolahan dan lakukan pengujian ulang pada siklus berikutnya.',
                'follow_up_deadline' => today()->addWeeks(2),
                'read_at' => null,
            ],
        );
        $letter->update(['letter_number' => $letter->buildLetterNumber($period)]);
        $owner->notifications()->delete();
        $owner->notify(new WarningLetterNotification($letter));

        Maintenance::query()->updateOrCreate(
            ['tank_id' => $tanks[InstallationPoint::Outlet->value]->id, 'title' => 'Pembersihan siklus: Outlet Paris Hassan'],
            [
                'type' => 'cleaning',
                'scheduled_at' => now()->addWeek(),
                'cycle_days' => 30,
                'status' => 'scheduled',
                'created_by' => $technician->id,
            ],
        );
        MaintenanceLog::query()->updateOrCreate(
            ['device_id' => $outlet->id, 'action' => 'Kalibrasi perangkat device-paris-hassan-outlet'],
            [
                'incident_id' => $openIncident->id,
                'recorded_by' => $technician->id,
                'performed_at' => today()->subDay(),
                'details' => 'Pemeriksaan konektor dan kalibrasi sensor pH; tindak lanjut insiden dijadwalkan.',
                'result' => MaintenanceLog::RESULT_PARTIAL,
            ],
        );

        $completedSchedule = LabDataSchedule::query()->updateOrCreate(
            [
                'series_id' => 'a15a0240-74f4-4c8f-a41b-7edee3bb0611',
                'scheduled_at' => today()->subDays(4)->startOfDay(),
            ],
            [
                'business_id' => $business->id,
                'device_id' => $outlet->id,
                'waste_type' => 'treated',
                'process_stage' => 'pemisahan',
                'frequency' => LabDataSchedule::FREQUENCY_ONCE,
                'status' => 'completed',
                'created_by' => $technician->id,
                'completed_at' => now()->subDays(4),
            ],
        );
        LabData::query()->updateOrCreate(
            ['lab_data_schedule_id' => $completedSchedule->id],
            [
                'business_id' => $business->id,
                'device_id' => $outlet->id,
                'input_by' => $technician->id,
                'waste_type' => 'treated',
                'process_stage' => 'pemisahan',
                'sampled_at' => today()->subDays(4)->toDateString(),
                'lab_name' => 'Lab Simulasi Paris Hassan',
                'ph' => 7.4,
                'bod' => 28,
                'cod' => 95,
                'tss' => 22,
                'oil_grease' => 4,
                'notes' => 'Sampel terjadwal; simulasi device-paris-hassan.',
            ],
        );

        LabData::query()->updateOrCreate(
            [
                'business_id' => $business->id,
                'sampled_at' => today()->subDays(2)->toDateString(),
                'waste_type' => 'raw',
                'lab_name' => 'Lab Simulasi Paris Hassan',
            ],
            [
                'device_id' => $inlet->id,
                'input_by' => $technician->id,
                'process_stage' => 'pembentukan',
                'ph' => 6.5,
                'bod' => 145,
                'cod' => 310,
                'tss' => 52,
                'oil_grease' => 16,
                'notes' => 'Sampel awal sebelum pengolahan.',
            ],
        );

        $this->schedule($business, $technician, $outlet, today(), 'once', 'b2f6d2c8-fbf0-4b5e-86db-92b0f52011a2');
        $this->schedule($business, $technician, $outlet, today()->addDays(7), 'monthly', 'd62e0d10-0d61-49af-9b78-3818ac31bb32');

        Guide::query()->updateOrCreate(
            ['category' => 'baku_mutu', 'title' => 'Panduan Pemeriksaan Sampel Paris Hassan'],
            ['content' => 'Catat pH, BOD, COD, TSS, dan minyak/lemak sesuai hasil laboratorium.', 'sort_order' => 1],
        );
        Guide::query()->updateOrCreate(
            ['category' => 'sop_perawatan', 'title' => 'SOP Perangkat device-paris-hassan'],
            ['content' => 'Periksa koneksi, bersihkan probe, lalu lakukan kalibrasi berkala.', 'sort_order' => 1],
        );
    }

    private function device(Business $business, Tank $tank, string $code, string $name, bool $online): Device
    {
        return Device::query()->updateOrCreate(
            ['device_code' => $code],
            [
                'business_id' => $business->id,
                'tank_id' => $tank->id,
                'name' => $name,
                'installation_point' => $tank->type,
                'installed_at' => today()->subMonth(),
                'status' => $online ? 'online' : 'offline',
                'last_seen_at' => $online ? now()->subMinutes(2) : now()->subMinutes(Device::offlineAfterMinutes() + 5),
            ],
        );
    }

    private function schedule(Business $business, User $technician, Device $device, Carbon $date, string $frequency, string $seriesId): void
    {
        LabDataSchedule::query()->updateOrCreate(
            ['series_id' => $seriesId, 'scheduled_at' => $date->copy()->startOfDay()],
            [
                'business_id' => $business->id,
                'device_id' => $device->id,
                'waste_type' => 'treated',
                'process_stage' => 'pemisahan',
                'frequency' => $frequency,
                'status' => 'scheduled',
                'created_by' => $technician->id,
                'completed_at' => null,
            ],
        );
    }
}
