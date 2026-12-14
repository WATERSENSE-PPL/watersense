<?php

namespace App\Http\Controllers\Usaha;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usaha\ComplianceReportRequest;
use App\Services\ComplianceReportService;
use Illuminate\View\View;

/**
 * WAT-26: halaman Kinerja (laporan kepatuhan baku mutu lingkungan) untuk pelaku usaha kuliner.
 */
class ComplianceReportController extends Controller
{
    public function index(ComplianceReportRequest $request, ComplianceReportService $service): View
    {
        $businesses = $request->user()->businesses()->orderBy('name')->get();
        $selected = $request->validated('usaha')
            ? $businesses->firstWhere('id', (int) $request->validated('usaha'))
            : $businesses->first();

        return view('usaha.kinerja.index', [
            'businesses' => $businesses,
            'selected' => $selected,
            'days' => $request->days(),
            'periods' => ComplianceReportRequest::PERIODS,
            'report' => $selected ? $service->build($selected, $request->days()) : null,
        ]);
    }
}
