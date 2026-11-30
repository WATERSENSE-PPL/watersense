<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Incident;
use App\Models\User;
use App\Models\WarningLetter;
use App\Support\ReportPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

class WarningLetterFactory extends Factory
{
    protected $model = WarningLetter::class;

    public function definition(): array
    {
        return [
            'incident_id' => Incident::factory(),
            'business_id' => fn (array $attributes) => Incident::find($attributes['incident_id'])?->business_id ?? Business::factory(),
            'issued_by' => User::factory()->state(['role' => Role::PengawasKawasan]),
            'type' => WarningLetter::TYPE_WARNING,
            'subject' => 'Peringatan pH limbah melebihi baku mutu',
            'body' => 'Hasil pemantauan menunjukkan pH limbah di atas ambang batas. Segera lakukan perbaikan pengolahan.',
            'follow_up_deadline' => null,
            'read_at' => null,
        ];
    }

    /** Surat berbasis laporan bulanan, contoh bulan: 2026-10. Usaha harus sudah punya pelanggaran pada bulan itu. */
    public function monthly(Business $business, string $month): static
    {
        $period = ReportPeriod::parse($month);

        return $this->state(fn () => [
            'incident_id' => WarningLetter::violationsFor($business->id, $period)->firstOrFail()->id,
            'business_id' => $business->id,
        ])->afterCreating(fn (WarningLetter $letter) => $letter->update([
            'letter_number' => $letter->buildLetterNumber($period),
        ]));
    }

    public function configure(): static
    {
        return $this->afterCreating(function (WarningLetter $letter) {
            if ($letter->letter_number === null) {
                $letter->update(['letter_number' => $letter->buildLetterNumber()]);
            }
        });
    }
}
