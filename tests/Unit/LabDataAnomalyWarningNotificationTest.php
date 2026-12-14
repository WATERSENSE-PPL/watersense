<?php

namespace Tests\Unit;

use App\Models\LabData;
use App\Notifications\LabDataAnomalyWarningNotification;
use Tests\TestCase;

class LabDataAnomalyWarningNotificationTest extends TestCase
{
    public function test_notifikasi_anomali_lab_mengandung_detail_tindakan_pencegahan(): void
    {
        $labData = new LabData([
            'waste_type' => 'raw',
            'sampled_at' => '2026-12-14',
        ]);

        $notification = new LabDataAnomalyWarningNotification($labData, [
            'parameter' => 'bod',
            'value' => 31.0,
            'threshold' => 30.0,
        ]);

        $data = $notification->toArray(new \stdClass);

        $this->assertSame(['database', 'broadcast'], $notification->via(new \stdClass));
        $this->assertSame('lab_data', $data['source']);
        $this->assertSame('raw', $data['waste_type']);
        $this->assertSame('bod', $data['parameter']);
        $this->assertSame(31.0, $data['value']);
        $this->assertSame(30.0, $data['threshold']);
        $this->assertStringContainsString('Lakukan tindakan pencegahan', $data['message']);
    }

    public function test_notifikasi_membedakan_limbah_kotor_dan_limbah_yang_sudah_diolah(): void
    {
        $raw = new LabData(['waste_type' => 'raw', 'sampled_at' => '2026-12-14']);
        $treated = new LabData(['waste_type' => 'treated', 'sampled_at' => '2026-12-14']);
        $anomaly = ['parameter' => 'cod', 'value' => 101.0, 'threshold' => 100.0];

        $rawMessage = (new LabDataAnomalyWarningNotification($raw, $anomaly))->toArray(new \stdClass)['message'];
        $treatedMessage = (new LabDataAnomalyWarningNotification($treated, $anomaly))->toArray(new \stdClass)['message'];

        $this->assertStringContainsString('limbah kotor', $rawMessage);
        $this->assertStringContainsString('limbah olahan', $treatedMessage);
    }
}
