<?php

namespace App\Http\Controllers;

use App\Events\LabDataRecorded;
use App\Http\Requests\StoreLabDataRequest;
use App\Models\Business;
use App\Models\LabData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        return view('lab-data.create', [
            'businesses' => Business::query()->with('devices')->orderBy('name')->get(),
            'thresholds' => config('water_quality.thresholds'),
        ]);
    }

    public function store(StoreLabDataRequest $request): RedirectResponse
    {
        $labData = LabData::create([
            'business_id' => $request->business_id,
            'device_id' => $request->device_id,
            'input_by' => Auth::id(),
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

        event(new LabDataRecorded($labData));

        if ($request->expectsJson()) {
            return response()->json($labData, 201);
        }

        return redirect()->route('lab-data.index')
            ->with('success', 'Data lab berhasil disimpan. Deteksi anomali langsung diperiksa; notifikasi diproses melalui antrean.');
    }
}
