<?php

namespace App\Http\Controllers;

use App\Models\WarningLetter;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Sisi pemilik usaha: membaca surat yang diterbitkan pengawas kawasan (WAT-28).
 */
class BusinessLetterController extends Controller
{
    public function index(Request $request): View
    {
        return view('usaha.surat.index', [
            'letters' => WarningLetter::query()
                ->whereIn('business_id', $request->user()->businesses()->select('id'))
                ->with('business', 'incident')
                ->latest('id')
                ->paginate(15),
        ]);
    }

    public function show(Request $request, WarningLetter $letter): View
    {
        abort_unless(
            $request->user()->businesses()->whereKey($letter->business_id)->exists(),
            403,
            'Anda tidak memiliki akses ke surat ini.',
        );

        if ($letter->read_at === null) {
            $letter->update(['read_at' => now()]);
        }

        return view('usaha.surat.show', [
            'letter' => $letter->load('business.owner', 'business.area', 'issuer', 'incident.device'),
        ]);
    }
}
