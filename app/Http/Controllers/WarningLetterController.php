<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWarningLetterRequest;
use App\Models\Incident;
use App\Models\WarningLetter;
use App\Notifications\WarningLetterNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Sisi pengawas kawasan (DLH): memilih pelanggaran baku mutu lalu
 * menerbitkan surat peringatan atau rekomendasi ke pemilik usaha (WAT-28).
 */
class WarningLetterController extends Controller
{
    public function violations(): View
    {
        return view('pengawas.pelanggaran.index', [
            'incidents' => Incident::query()
                ->with('device', 'business')
                ->withCount('warningLetters')
                ->latest('id')
                ->paginate(15),
        ]);
    }

    public function index(): View
    {
        return view('pengawas.surat.index', [
            'letters' => WarningLetter::query()
                ->with('business', 'issuer')
                ->latest('id')
                ->paginate(15),
        ]);
    }

    public function create(Incident $incident): View
    {
        return view('pengawas.surat.create', [
            'incident' => $incident->load('device', 'business.owner')->loadCount('warningLetters'),
            'types' => WarningLetter::TYPES,
        ]);
    }

    public function store(StoreWarningLetterRequest $request, Incident $incident): RedirectResponse
    {
        $letter = DB::transaction(function () use ($request, $incident) {
            $letter = WarningLetter::create([
                ...$request->validated(),
                'incident_id' => $incident->id,
                'business_id' => $incident->business_id,
                'issued_by' => $request->user()->id,
            ]);

            $letter->update(['letter_number' => $letter->buildLetterNumber()]);

            return $letter;
        });

        $incident->business->owner->notify(new WarningLetterNotification($letter->load('incident')));

        return to_route('pengawas.surat.show', $letter)
            ->with('status', 'Surat berhasil diterbitkan dan sudah dikirim ke pemilik usaha.');
    }

    public function show(WarningLetter $letter): View
    {
        return view('pengawas.surat.show', [
            'letter' => $letter->load('incident.device', 'business.owner', 'issuer'),
        ]);
    }
}
