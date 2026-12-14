<?php

namespace Tests\Unit;

use App\Models\LabData;
use Tests\TestCase;

class LabDataTest extends TestCase
{
    public function test_data_lab_dapat_menampung_limbah_kotor_dan_limbah_yang_sudah_diolah(): void
    {
        $raw = new LabData([
            'waste_type' => 'raw',
            'ph' => 6.5,
            'bod' => 40,
        ]);

        $treated = new LabData([
            'waste_type' => 'treated',
            'ph' => 7,
            'bod' => 20,
        ]);

        $this->assertSame('raw', $raw->waste_type);
        $this->assertSame('treated', $treated->waste_type);
        $this->assertSame(40, $raw->bod);
        $this->assertSame(20, $treated->bod);
    }

    public function test_tanggal_sampling_dikonversi_ke_objek_tanggal(): void
    {
        $labData = new LabData(['sampled_at' => '2026-12-14']);

        $this->assertSame('2026-12-14', $labData->sampled_at->toDateString());
    }
}
