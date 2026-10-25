<?php

namespace App\Http\Controllers;

use App\Enums\InstallationPoint;
use App\Http\Requests\StoreDeviceRequest;
use App\Models\Business;
use App\Models\Device;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(): View
    {
        return view('teknisi.perangkat.index', [
            'devices' => Device::query()->latest('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('teknisi.perangkat.create', [
            'installationPoints' => InstallationPoint::cases(),
            'businessAvailable' => Business::query()->exists(),
        ]);
    }

    public function store(StoreDeviceRequest $request): RedirectResponse
    {
        // Sistem single-tenant: perangkat otomatis milik satu-satunya usaha.
        $businessId = Business::query()->value('id');

        if (! $businessId) {
            return back()->withInput()->withErrors([
                'business' => 'Data usaha belum tersedia. Hubungi admin.',
            ]);
        }

        Device::query()->create([
            ...$request->validated(),
            'business_id' => $businessId,
        ]);

        return to_route('teknisi.perangkat.index')
            ->with('status', 'Perangkat berhasil didaftarkan.');
    }
}
