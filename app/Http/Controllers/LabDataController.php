<?php

namespace App\Http\Controllers;

use App\Events\LabDataRecorded;
use App\Http\Requests\StoreLabDataRequest;
use App\Models\Business;
use App\Models\LabData;
use App\Models\LabDataSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LabDataController extends Controller
{
    private const SAMPLE_FIELDS = [
        'business_id', 'device_id', 'waste_type', 'process_stage', 'sampled_at', 'lab_name',
        'ph', 'bod', 'cod', 'tss', 'oil_grease', 'notes',
    ];

    public function index(Request $request): View
    {
        $query = LabData::query()->with(['business', 'device', 'technician']);

        if ($request->filled('business_id')) {
            $query->where('business_id', $request->business_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('sampled_at', $request->date);
        }

        if ($request->filled('waste_type')) {
            $query->where('waste_type', $request->waste_type);
        }

        return view('lab-data.index', [
            'labData' => $query->latest()->paginate(15),
            'businesses' => Business::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $schedules = LabDataSchedule::query()
            ->with('business')
            ->where('status', 'scheduled')
            ->whereDate('scheduled_at', '<=', today())
            ->orderBy('scheduled_at')
            ->get();

        return view('lab-data.create', [
            'businesses' => Business::query()->with('devices')->orderBy('name')->get(),
            'schedules' => $schedules,
            'scheduleId' => request()->integer('schedule'),
        ]);
    }

    public function store(StoreLabDataRequest $request): RedirectResponse
    {
        $labData = DB::transaction(function () use ($request) {
            $schedule = $this->lockedMatchingSchedule($request);

            $labData = LabData::create([
                ...$this->sampleInput($request, self::SAMPLE_FIELDS),
                'input_by' => Auth::id(),
                'lab_data_schedule_id' => $schedule?->id,
            ]);

            $schedule?->complete(Carbon::parse($request->sampled_at));

            return $labData;
        });

        event(new LabDataRecorded($labData));

        if ($request->expectsJson()) {
            return response()->json($labData, 201);
        }

        return redirect()->route('lab-data.index')->with('success', 'Data lab berhasil disimpan.');
    }

    /**
     * The open schedule this sample fulfils, locked until the transaction ends;
     * null when the form names no schedule.
     *
     * @throws ValidationException when the schedule is closed or does not match the sample
     */
    private function lockedMatchingSchedule(StoreLabDataRequest $request): ?LabDataSchedule
    {
        if (! $request->filled('lab_data_schedule_id')) {
            return null;
        }

        $schedule = LabDataSchedule::query()
            ->whereKey($request->integer('lab_data_schedule_id'))
            ->where('status', 'scheduled')
            ->lockForUpdate()
            ->first();

        if (! $schedule) {
            throw ValidationException::withMessages([
                'lab_data_schedule_id' => 'Jadwal ini sudah selesai atau tidak tersedia.',
            ]);
        }

        if (! $schedule->matchesSample($this->sampleInput($request, ['business_id', 'device_id', 'waste_type', 'process_stage', 'sampled_at']))) {
            throw ValidationException::withMessages([
                'lab_data_schedule_id' => 'Data sampel harus sesuai dengan usaha, perangkat, jenis, tahap, dan tanggal jadwal.',
            ]);
        }

        return $schedule;
    }

    /** The given fields from the request, null for any that were not sent. */
    private function sampleInput(StoreLabDataRequest $request, array $fields): array
    {
        return array_combine($fields, array_map(fn (string $field) => $request->input($field), $fields));
    }
}
