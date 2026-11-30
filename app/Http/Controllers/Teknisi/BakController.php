<?php

namespace App\Http\Controllers\Teknisi;

use App\Enums\InstallationPoint;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teknisi\BakRequest;
use App\Models\Business;
use App\Models\Tank;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BakController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(array_keys(config('bak.types')))],
            'status' => ['nullable', Rule::in(array_keys(config('bak.statuses')))],
        ]);

        $baks = Tank::query()
            ->with('business')
            ->withCount('devices')
            ->when($filters['q'] ?? null, function ($query, string $term) {
                $term = '%'.$term.'%';
                $query->where(fn ($query) => $query
                    ->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term));
            })
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('type', $type))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('business_id')
            ->orderBy('sequence')
            ->paginate(10)
            ->withQueryString();

        return view('teknisi.bak.index', [
            'baks' => $baks,
            'types' => config('bak.types'),
            'statuses' => config('bak.statuses'),
        ]);
    }

    public function create(): View
    {
        return view('teknisi.bak.form', [
            'bak' => new Tank(['status' => 'active']),
            'businesses' => Business::query()->orderBy('name')->get(['id', 'name']),
            'types' => config('bak.types'),
            'statuses' => config('bak.statuses'),
        ]);
    }

    public function store(BakRequest $request): RedirectResponse
    {
        Tank::create($request->validated());

        return to_route('teknisi.bak.index')->with('success', 'Bak berhasil ditambahkan.');
    }

    public function edit(Tank $bak): View
    {
        return view('teknisi.bak.form', [
            'bak' => $bak->load('business'),
            'businesses' => collect(),
            'types' => config('bak.types'),
            'statuses' => config('bak.statuses'),
        ]);
    }

    public function update(BakRequest $request, Tank $bak): RedirectResponse
    {
        $bak->update($request->validated());

        return to_route('teknisi.bak.index')->with('success', 'Data bak diperbarui.');
    }

    public function updateStatus(Request $request, Tank $bak): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(config('bak.statuses')))],
        ]);

        $bak->update($data);

        return back()->with('success', 'Status bak diubah.');
    }

    public function destroy(Tank $bak): RedirectResponse
    {
        if ($bak->inUse()) {
            return back()->with('error', 'Bak masih terhubung dengan perangkat atau jadwal. Nonaktifkan saja, jangan dihapus.');
        }

        $bak->delete();

        return to_route('teknisi.bak.index')->with('success', 'Bak dihapus.');
    }
}
