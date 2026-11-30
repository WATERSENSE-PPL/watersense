<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDeviceRequest;
use App\Models\Business;
use App\Models\Device;
use App\Models\Tank;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(): Response
    {
        $tokenBaru = session('token_baru');

        $response = response()->view('teknisi.perangkat.index', [
            'devices' => Device::query()->latest('id')->paginate(15),
            'ringkasan' => $this->ringkasanKoneksi(),
            'batasOfflineMenit' => Device::offlineAfterMinutes(),
            'tokenBaru' => $tokenBaru ? decrypt($tokenBaru) : null,
        ]);

        // Token hanya tampil sekali, jadi halamannya tidak boleh tersimpan di cache browser.
        return $tokenBaru ? $response->header('Cache-Control', 'no-store') : $response;
    }

    /** Dipanggil halaman daftar tiap beberapa detik agar badge dan "terakhir terlihat" tetap terbaru (WAT-5). */
    public function status(): JsonResponse
    {
        $perangkat = Device::query()->get()->mapWithKeys(fn (Device $device) => [
            $device->id => [
                'badge' => Blade::render(
                    '<x-status-perangkat :status="$status" />',
                    ['status' => $device->connection_status],
                ),
                'terakhir_relatif' => $device->last_seen_human,
                'terakhir_absolut' => $device->last_seen_at?->format('d-m-Y H:i') ?? '—',
            ],
        ]);

        return response()->json([
            'perangkat' => $perangkat,
            'ringkasan' => $this->ringkasanKoneksi(),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function create(): View
    {
        return view('teknisi.perangkat.create', [
            'businesses' => Business::query()->orderBy('name')->get(['id', 'name']),
            'tanks' => Tank::query()->active()->with('business:id,name')->orderBy('business_id')->orderBy('sequence')->get(['id', 'business_id', 'code', 'name', 'type']),
        ]);
    }

    public function store(StoreDeviceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tank = Tank::query()
            ->where('business_id', $data['business_id'])
            ->where('status', 'active')
            ->findOrFail($data['tank_id']);

        $device = Device::query()->create([
            ...$data,
            'installation_point' => $tank->type,
        ]);

        return $this->keDaftarDenganTokenBaru($device, 'Perangkat berhasil didaftarkan.');
    }

    public function regenerateToken(Device $device): RedirectResponse
    {
        return $this->keDaftarDenganTokenBaru($device, 'Token perangkat berhasil dibuat ulang.');
    }

    private function ringkasanKoneksi(): array
    {
        return [
            'total' => Device::query()->count(),
            'online' => Device::query()->online()->count(),
            'offline' => Device::query()->offline()->count(),
            'error' => Device::query()->where('status', 'error')->count(),
        ];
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
