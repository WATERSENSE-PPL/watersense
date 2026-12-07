<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLabDataScheduleRequest;
use App\Models\Business;
use App\Models\Device;
use App\Models\LabDataSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Str;

class LabDataScheduleController extends Controller
{
    public function index(): View
    {
        return view('lab-data-schedules.index', [
            'isTechnician' => true,
            'businesses' => Business::query()->with('devices')->orderBy('name')->get(),
            'schedules' => LabDataSchedule::query()
                ->with(['business', 'device', 'creator', 'labData'])
                ->orderByRaw("CASE WHEN status = 'scheduled' THEN 0 ELSE 1 END")
                ->orderBy('scheduled_at')
                ->orderBy('id')
                ->paginate(20),
        ]);
    }

    public function store(StoreLabDataScheduleRequest $request): RedirectResponse
    {
        LabDataSchedule::query()->create([
            ...$request->validated(),
            'series_id' => (string) Str::uuid(),
            'status' => 'scheduled',
            'created_by' => $request->user()->id,
        ]);

        return to_route('teknisi.lab-data-schedules.index')
            ->with('status', 'Jadwal input data lab berhasil dibuat.');
    }

    public function businessIndex(Request $request): View
    {
        return view('lab-data-schedules.index', [
            'isTechnician' => false,
            'businesses' => collect(),
            'schedules' => LabDataSchedule::query()
                ->with(['business', 'device', 'creator', 'labData'])
                ->whereHas('business', fn ($query) => $query->where('owner_id', $request->user()->id))
                ->orderByRaw("CASE WHEN status = 'scheduled' THEN 0 ELSE 1 END")
                ->orderBy('scheduled_at')
                ->orderBy('id')
                ->paginate(20),
        ]);
    }
}
