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
            $schedule = null;

            if ($request->filled('lab_data_schedule_id')) {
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

                if (
                    (int) $schedule->business_id !== (int) $request->business_id
                    || (int) $schedule->device_id !== (int) ($request->device_id ?: 0)
                    || $schedule->waste_type !== $request->waste_type
                    || $schedule->process_stage !== $request->process_stage
                    || Carbon::parse($request->sampled_at)->lt($schedule->scheduled_at)
                ) {
                    throw ValidationException::withMessages([
                        'lab_data_schedule_id' => 'Data sampel harus sesuai dengan usaha, perangkat, jenis, tahap, dan tanggal jadwal.',
                    ]);
                }
            }

            $labData = LabData::create([
                'business_id' => $request->business_id,
                'device_id' => $request->device_id,
                'input_by' => Auth::id(),
                'lab_data_schedule_id' => $schedule?->id,
                'waste_type' => $request->waste_type,
                'process_stage' => $request->process_stage,
                'sampled_at' => $request->sampled_at,
                'lab_name' => $request->lab_name,
                'ph' => $request->ph,
                'bod' => $request->bod,
                'cod' => $request->cod,
                'tss' => $request->tss,
                'oil_grease' => $request->oil_grease,
                'notes' => $request->notes,
            ]);

            if ($schedule) {
                $schedule->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);

                if ($schedule->frequency === LabDataSchedule::FREQUENCY_MONTHLY) {
                    $nextDate = $schedule->scheduled_at->copy()->addMonthNoOverflow();
                    $sampledAt = Carbon::parse($request->sampled_at);

                    while ($nextDate->lte($sampledAt)) {
                        $nextDate->addMonthNoOverflow();
                    }

                    LabDataSchedule::query()->create([
                        'series_id' => $schedule->series_id,
                        'business_id' => $schedule->business_id,
                        'device_id' => $schedule->device_id,
                        'waste_type' => $schedule->waste_type,
                        'process_stage' => $schedule->process_stage,
                        'scheduled_at' => $nextDate->toDateString(),
                        'frequency' => $schedule->frequency,
                        'status' => 'scheduled',
                        'created_by' => $schedule->created_by,
                    ]);
                }
            }

            return $labData;
        });

        event(new LabDataRecorded($labData));

        if ($request->expectsJson()) {
            return response()->json($labData, 201);
        }

        return redirect()->route('lab-data.index')->with('success', 'Data lab berhasil disimpan.');
    }
}
