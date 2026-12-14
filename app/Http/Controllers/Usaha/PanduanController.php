<?php

namespace App\Http\Controllers\Usaha;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\LabData;
use App\Models\SensorData;
use App\Models\Tank;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PanduanController extends Controller
{
    private const QUALITY_PARAMETERS = [
        'ph' => ['label' => 'pH', 'unit' => '-'],
        'bod' => ['label' => 'BOD', 'unit' => 'mg/L'],
        'cod' => ['label' => 'COD', 'unit' => 'mg/L'],
        'tss' => ['label' => 'TSS', 'unit' => 'mg/L'],
        'oil_grease' => ['label' => 'Minyak dan lemak', 'unit' => 'mg/L'],
    ];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'bak' => ['nullable', 'integer'],
        ]);

        $baks = Tank::query()
            ->active()
            ->whereHas('business', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->with('business')
            ->orderBy('business_id')
            ->orderBy('sequence')
            ->get();
        $selected = $baks->firstWhere('id', (int) ($filters['bak'] ?? 0));

        return view('usaha.panduan.index', [
            'c' => config('panduan_usaha'),
            'teknisi' => User::where('role', Role::TeknisiOperasional->value)
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'baks' => $baks,
            'bakInfo' => $selected ? $this->bakInfo($selected) : null,
            'bakuMutu' => $this->bakuMutu(),
        ]);
    }

    /** Latest sensor reading and treated lab sample of one bak, with its function and evaluation. */
    private function bakInfo(Tank $bak): array
    {
        $onThisBak = fn ($query) => $query->where('tank_id', $bak->id);
        $latest = SensorData::query()
            ->whereHas('device', $onThisBak)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();
        $latestLab = LabData::query()
            ->where('business_id', $bak->business_id)
            ->where('waste_type', 'treated')
            ->whereHas('device', $onThisBak)
            ->orderByDesc('sampled_at')
            ->orderByDesc('id')
            ->first();

        return [
            'bak' => $bak,
            'latest' => $latest,
            'latest_lab' => $latestLab,
            'fungsi' => config('panduan_usaha.fungsi_bak.'.($bak->type?->value ?? $bak->type)),
            'evaluasi' => $this->evaluate($latest, $latestLab),
        ];
    }

    /** Quality standards that have a plain-language explanation in the guide. */
    private function bakuMutu(): Collection
    {
        return collect(config('water_quality.quality_standards', []))
            ->filter(fn (array $standard, string $key) => config("panduan_usaha.baku_mutu.{$key}") !== null)
            ->map(function (array $standard, string $key): array {
                $description = config("panduan_usaha.baku_mutu.{$key}");

                return [
                    'param' => $description['param'],
                    'batas' => isset($standard['min'])
                        ? $standard['min'].' - '.$standard['max']
                        : (string) ($standard['max'] ?? 'Tidak diatur'),
                    'satuan' => self::QUALITY_PARAMETERS[$key]['unit'],
                    'arti' => $description['arti'],
                ];
            })
            ->values();
    }

    private function evaluate(?SensorData $sensorData, ?LabData $labData): array
    {
        $standards = config('water_quality.quality_standards', []);
        $values = [
            'ph' => $sensorData?->ph,
            'bod' => $labData?->bod,
            'cod' => $labData?->cod,
            'tss' => $labData?->tss,
            'oil_grease' => $labData?->oil_grease,
        ];

        return collect(self::QUALITY_PARAMETERS)
            ->filter(fn (array $meta, string $key) => isset($standards[$key]))
            ->map(fn (array $meta, string $key) => [
                'label' => $meta['label'],
                'value' => $values[$key],
                'unit' => $meta['unit'],
                'ok' => $values[$key] === null ? null : $this->withinStandard($values[$key], $standards[$key]),
            ])
            ->values()
            ->all();
    }

    private function withinStandard($value, array $standard): bool
    {
        return (! isset($standard['min']) || $value >= $standard['min'])
            && (! isset($standard['max']) || $value <= $standard['max']);
    }
}
