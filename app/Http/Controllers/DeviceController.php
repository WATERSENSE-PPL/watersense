<?php

namespace App\Http\Controllers;

use App\Enums\InstallationPoint;
use App\Http\Requests\StoreDeviceRequest;
use App\Models\Business;
use App\Models\Device;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(): Response
    {
        $tokenBaru = session('token_baru');

        $response = response()->view('teknisi.perangkat.index', [
            'devices' => Device::query()->latest('id')->paginate(15),
            'tokenBaru' => $tokenBaru ? decrypt($tokenBaru) : null,
        ]);

        // Token hanya tampil sekali, jadi halamannya tidak boleh tersimpan di cache browser.
        return $tokenBaru ? $response->header('Cache-Control', 'no-store') : $response;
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

        $device = Device::query()->create([
            ...$request->validated(),
            'business_id' => $businessId,
        ]);

        return $this->keDaftarDenganTokenBaru($device, 'Perangkat berhasil didaftarkan.');
    }

    public function regenerateToken(Device $device): RedirectResponse
    {
        return $this->keDaftarDenganTokenBaru($device, 'Token perangkat berhasil dibuat ulang.');
    }

    /**
     * Flash session disimpan di session store, jadi token dienkripsi agar
     * teks aslinya tidak tersimpan apa adanya.
     */
    private function keDaftarDenganTokenBaru(Device $device, string $pesan): RedirectResponse
    {
        return to_route('teknisi.perangkat.index')
            ->with('status', $pesan)
            ->with('token_baru', encrypt([
                'device_code' => $device->device_code,
                'token' => $device->issueApiToken(),
            ]));
    }
}
