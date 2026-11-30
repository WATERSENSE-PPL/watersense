<?php

namespace Tests\Unit;

use App\Models\LabData;
use App\Services\ComplianceReportService;
use Tests\TestCase;

/**
 * WAT-26: aturan penilaian satu sampel terhadap baku mutu
 * (config/water_quality.php -> quality_standards). Tanpa database.
 */
class ComplianceReportServiceTest extends TestCase
{
    private function evaluate(array $values): array
    {
        $sample = new LabData($values);

        return app(ComplianceReportService::class)->evaluateSample($sample);
    }

    public function test_semua_parameter_dalam_batas_memenuhi(): void
    {
        $result = $this->evaluate(['ph' => 7, 'bod' => 20, 'cod' => 80, 'tss' => 25, 'oil_grease' => 3]);

        $this->assertTrue($result['compliant']);
        $this->assertCount(5, $result['parameters']);
        $this->assertSame([], $result['violations']);
    }

    public function test_nilai_sama_dengan_batas_atas_masih_memenuhi(): void
    {
        $this->assertTrue($this->evaluate(['bod' => 30, 'ph' => 9.0])['compliant']);
    }

    public function test_nilai_di_atas_batas_melanggar_dan_selisihnya_dicatat(): void
    {
        $result = $this->evaluate(['cod' => 130]);

        $this->assertFalse($result['compliant']);
        $this->assertSame('cod', $result['violations'][0]['key']);
        $this->assertEquals(30.0, $result['violations'][0]['excess']);
    }

    public function test_ph_di_luar_rentang_melanggar_di_kedua_sisi(): void
    {
        $this->assertFalse($this->evaluate(['ph' => 5.9])['compliant']);
        $this->assertFalse($this->evaluate(['ph' => 9.1])['compliant']);
    }

    public function test_parameter_kosong_dilewati_dan_tidak_dianggap_melanggar(): void
    {
        $result = $this->evaluate(['bod' => 10]);

        $this->assertTrue($result['compliant']);
        $this->assertNull(collect($result['parameters'])->firstWhere('key', 'cod')['status']);
    }

    public function test_sampel_tanpa_nilai_sama_sekali_tidak_bisa_dinilai(): void
    {
        $this->assertNull($this->evaluate([])['compliant']);
    }
}
