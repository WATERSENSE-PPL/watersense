<?php

namespace App\Http\Controllers\Usaha;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\LabData;
use App\Models\SensorData;
use App\Models\Tank;
use App\Models\User;
use Illuminate\Http\Request;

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

        $teknisi = User::where('role', Role::TeknisiOperasional->value)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $baks = Tank::query()
            ->active()
            ->whereHas('business', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->with('business')
            ->orderBy('business_id')
            ->orderBy('sequence')
            ->get();

        $selected = $baks->firstWhere('id', (int) ($filters['bak'] ?? 0));
        $bakInfo = null;
        if ($selected) {
            $latest = SensorData::query()
                ->whereHas('device', fn ($query) => $query->where('tank_id', $selected->id))
                ->orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->first();

            $latestLab = LabData::query()
                ->where('business_id', $selected->business_id)
                ->where('waste_type', 'treated')
                ->whereHas('device', fn ($query) => $query->where('tank_id', $selected->id))
                ->orderByDesc('sampled_at')
                ->orderByDesc('id')
                ->first();

            $bakInfo = [
                'bak' => $selected,
                'latest' => $latest,
                'latest_lab' => $latestLab,
                'fungsi' => config("panduan_usaha.fungsi_bak.".($selected->type?->value ?? $selected->type)),
                'evaluasi' => $this->evaluate($latest, $latestLab),
            ];
        }

        $bakuMutu = collect(config('water_quality.quality_standards', []))
            ->filter(fn (array $standard, string $key) => config("panduan_usaha.baku_mutu.{$key}") !== null)
            ->map(function (array $standard, string $key): array {
                $description = config("panduan_usaha.baku_mutu.{$key}");
                $limit = isset($standard['min'])
                    ? $standard['min'].' - '.$standard['max']
                    : (string) ($standard['max'] ?? 'Tidak diatur');

                return [
                    'param' => $description['param'],
                    'batas' => $limit,
                    'satuan' => self::QUALITY_PARAMETERS[$key]['unit'],
                    'arti' => $description['arti'],
                ];
            })
            ->values();

        return view('usaha.panduan.index', [
            'c' => config('panduan_usaha'),
            'teknisi' => $teknisi,
            'baks' => $baks,
            'bakInfo' => $bakInfo,
            'bakuMutu' => $bakuMutu,
        ]);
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

        $evaluations = [];
        foreach (self::QUALITY_PARAMETERS as $key => $meta) {
            if (! isset($standards[$key])) {
                continue;
            }

            $value = $values[$key];
            $ok = null;
            if ($value !== null) {
                $ok = (! isset($standards[$key]['min']) || $value >= $standards[$key]['min'])
                    && (! isset($standards[$key]['max']) || $value <= $standards[$key]['max']);
            }

            $evaluations[] = [
                'label' => $meta['label'],
                'value' => $value,
                'unit' => $meta['unit'],
                'ok' => $ok,
            ];
        }

        return $evaluations;
    }
}
