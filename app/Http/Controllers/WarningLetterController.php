<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWarningLetterRequest;
use App\Models\Business;
use App\Models\Incident;
use App\Models\WarningLetter;
use App\Notifications\WarningLetterNotification;
use App\Support\ReportPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Sisi pengawas kawasan (DLH): melihat rekap pelanggaran baku mutu per bulan lalu
 * menerbitkan surat peringatan atau rekomendasi ke pemilik usaha (WAT-28).
 */
class WarningLetterController extends Controller
{
    public function violations(Request $request): View
    {
        $bulan = $request->query('bulan');
        $period = ReportPeriod::parse(is_string($bulan) ? $bulan : null);

        // Masukan tidak valid atau bulan yang belum berakhir kembali ke bulan terakhir.
        if (! $period?->isClosed()) {
            $period = ReportPeriod::lastClosed();
        }

        $inPeriod = fn ($query) => $query->activeInPeriod($period);
        $currentPeriod = ReportPeriod::fromDate(now());

        return view('pengawas.pelanggaran.index', [
            'period' => $period,
            'periods' => $this->closedPeriods(),
            'businesses' => Business::query()
                ->whereHas('incidents', $inPeriod)
                ->with([
                    'area',
                    'warningLetters' => fn ($query) => $query->monthlyFor($period),
                ])
                ->withCount([
                    'incidents as violations_count' => $inPeriod,
                    'incidents as critical_count' => fn ($query) => $query->activeInPeriod($period)->where('severity', 'critical'),
                ])
                ->withCasts(['violations_count' => 'integer', 'critical_count' => 'integer'])
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(15)
                ->withQueryString(),
            'currentPeriod' => $currentPeriod,
            'currentCount' => Business::query()
                ->whereHas('incidents', fn ($query) => $query->activeInPeriod($currentPeriod))
                ->count(),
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

    public function create(Business $business, string $period): View|RedirectResponse
    {
        $period = $this->closedPeriodOrFail($period);

        if ($letter = $this->issuedLetter($business, $period)) {
            return $this->alreadyIssued($letter);
        }

        $violations = WarningLetter::violationsFor($business->id, $period);
        abort_if($violations->isEmpty(), 404);

        return view('pengawas.surat.create', [
            'business' => $business->load('owner', 'area'),
            'period' => $period,
            'violations' => $violations,
            'types' => WarningLetter::TYPES,
        ]);
    }

    public function store(StoreWarningLetterRequest $request, Business $business, string $period): RedirectResponse
    {
        $period = $this->closedPeriodOrFail($period);

        // Surat bulanan merujuk pelanggaran pertama dalam daftar, bisa yang berlanjut dari bulan sebelumnya.
        $firstViolation = WarningLetter::violationsFor($business->id, $period)->first();
        abort_if($firstViolation === null, 404);

        $letter = DB::transaction(function () use ($request, $business, $period, $firstViolation) {
            // Kunci baris usaha lebih dulu agar dua pengiriman bersamaan diproses bergantian,
            // sehingga satu usaha hanya mendapat satu surat bulanan per periode.
            Business::query()->whereKey($business->id)->lockForUpdate()->first();

            if ($existing = $this->issuedLetter($business, $period)) {
                return $existing;
            }

            $letter = WarningLetter::create([
                ...$request->validated(),
                'incident_id' => $firstViolation->id,
                'business_id' => $business->id,
                'issued_by' => $request->user()->id,
            ]);

            $letter->update(['letter_number' => $letter->buildLetterNumber($period)]);

            return $letter;
        });

        if (! $letter->wasRecentlyCreated) {
            return $this->alreadyIssued($letter);
        }

        $business->owner->notify(new WarningLetterNotification($letter));

        return to_route('pengawas.surat.show', $letter)
            ->with('status', 'Surat berhasil diterbitkan dan sudah dikirim ke pemilik usaha.');
    }

    public function show(WarningLetter $letter): View
    {
        return view('pengawas.surat.show', [
            'letter' => $letter->load('business.owner', 'business.area', 'issuer', 'incident.device'),
        ]);
    }

    /**
     * Pilihan bulan yang sudah berakhir, terbaru lebih dulu, sejak insiden pertama.
     *
     * @return list<ReportPeriod>
     */
    private function closedPeriods(): array
    {
        $latest = ReportPeriod::lastClosed();
        $earliest = Incident::query()->min('created_at');
        $first = $earliest ? ReportPeriod::fromDate(Carbon::parse($earliest))->start : $latest->start;

        $periods = [$latest];

        for ($month = $latest->start->subMonth(); $month->gte($first); $month = $month->subMonth()) {
            $periods[] = ReportPeriod::fromDate($month);
        }

        return $periods;
    }

    private function closedPeriodOrFail(string $period): ReportPeriod
    {
        $parsed = ReportPeriod::parse($period);
        abort_unless($parsed?->isClosed() === true, 404);

        return $parsed;
    }

    private function issuedLetter(Business $business, ReportPeriod $period): ?WarningLetter
    {
        return $business->warningLetters()->monthlyFor($period)->first();
    }

    private function alreadyIssued(WarningLetter $letter): RedirectResponse
    {
        return to_route('pengawas.surat.show', $letter)->with('status', sprintf(
            'Surat untuk periode %s sudah pernah diterbitkan.',
            $letter->reportPeriod()->label(),
        ));
    }
}
