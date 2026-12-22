<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResolveIncidentRequest;
use App\Http\Requests\StoreIncidentPhotoRequest;
use App\Models\Incident;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class IncidentController extends Controller
{
    private const INVALID_STATUS_TRANSITION_MESSAGE = 'Transisi status tidak valid dari status saat ini.';

    public function index(): View
    {
        return view('teknisi.insiden.index', [
            'incidents' => Incident::query()->with('device.tank', 'business')->latest('id')->paginate(15),
        ]);
    }

    public function show(Incident $incident): View
    {
        return view('teknisi.insiden.show', [
            'incident' => $incident->load('device.tank', 'business', 'handler', 'photos'),
        ]);
    }

    public function storePhoto(StoreIncidentPhotoRequest $request, Incident $incident): RedirectResponse
    {
        $path = $request->file('photo')->store('incident-photos', 'public');

        $incident->photos()->create([
            'photo_path' => $path,
            'uploaded_by' => $request->user()->id,
        ]);

        return to_route('teknisi.insiden.show', $incident)
            ->with('status', 'Foto bukti berhasil diunggah.');
    }

    public function acknowledge(Incident $incident): RedirectResponse
    {
        if ($incident->status !== 'open') {
            return back()->withErrors(['status' => self::INVALID_STATUS_TRANSITION_MESSAGE]);
        }

        $incident->update([
            'status' => 'acknowledged',
            'handled_by' => auth()->id(),
            'acknowledged_at' => now(),
        ]);

        return to_route('teknisi.insiden.show', $incident)
            ->with('status', 'Insiden dikonfirmasi (acknowledged).');
    }

    public function startProgress(Incident $incident): RedirectResponse
    {
        if ($incident->status !== 'acknowledged') {
            return back()->withErrors(['status' => self::INVALID_STATUS_TRANSITION_MESSAGE]);
        }

        $incident->update([
            'status' => 'in_progress',
            'handled_by' => auth()->id(),
        ]);

        return to_route('teknisi.insiden.show', $incident)
            ->with('status', 'Insiden sedang dikerjakan.');
    }

    public function resolve(ResolveIncidentRequest $request, Incident $incident): RedirectResponse
    {
        if ($incident->status !== 'in_progress') {
            return back()->withErrors(['status' => self::INVALID_STATUS_TRANSITION_MESSAGE]);
        }

        $incident->update([
            'resolution_notes' => $request->validated('resolution_notes'),
            'status' => 'resolved',
            'resolved_at' => now(),
            'handled_by' => auth()->id(),
        ]);

        return to_route('teknisi.insiden.show', $incident)
            ->with('status', 'Insiden telah diselesaikan.');
    }
}
