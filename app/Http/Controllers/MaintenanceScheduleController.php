<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMaintenanceScheduleRequest;
use App\Models\Business;
use App\Models\Maintenance;
use App\Models\Tank;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceScheduleController extends Controller
{
    public function index(): View
    {
        return view('teknisi.jadwal-pembersihan.index', [
            'businesses' => Business::query()->orderBy('name')->get(['id', 'name']),
            'tanks' => Tank::query()
                ->active()
                ->with('business:id,name')
                ->orderBy('business_id')
                ->orderBy('sequence')
                ->get(['id', 'business_id', 'name', 'code', 'type']),
            'maintenances' => Maintenance::query()
                ->with(['tank.business', 'creator'])
                ->where('type', 'cleaning')
                ->where('status', 'scheduled')
                ->orderBy('scheduled_at')
                ->orderBy('id')
                ->paginate(15),
        ]);
    }

    public function store(StoreMaintenanceScheduleRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $tank = Tank::query()
            ->where('business_id', $validated['business_id'])
            ->where('status', 'active')
            ->findOrFail($validated['tank_id']);

        $tank->maintenances()->create([
            'type' => 'cleaning',
            'title' => 'Pembersihan siklus: '.$tank->name,
            'scheduled_at' => $validated['scheduled_at'],
            'cycle_days' => $validated['cycle_days'],
            'created_by' => $request->user()->id,
        ]);

        return to_route('teknisi.jadwal-pembersihan.index')
            ->with('status', 'Jadwal pembersihan siklus bak berhasil dibuat.');
    }

    public function businessIndex(Request $request): View
    {
        return view('usaha.jadwal-pembersihan.index', [
            'maintenances' => Maintenance::query()
                ->with('tank.business')
                ->where('type', 'cleaning')
                ->where('status', 'scheduled')
                ->whereHas('tank.business', fn ($query) => $query->where('owner_id', $request->user()->id))
                ->orderBy('scheduled_at')
                ->orderBy('id')
                ->paginate(15),
        ]);
    }
}
