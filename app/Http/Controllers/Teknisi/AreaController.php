<?php

namespace App\Http\Controllers\Teknisi;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\AreaRequest;
use App\Models\Area;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AreaController extends Controller
{
    public function index(): View
    {
        return view('teknisi.master-data.areas.index', [
            'areas' => Area::query()
                ->withCount(['businesses', 'supervisors'])
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('teknisi.master-data.areas.form', [
            'area' => new Area,
            'supervisors' => $this->supervisors(),
            'selectedSupervisors' => [],
        ]);
    }

    public function store(AreaRequest $request): RedirectResponse
    {
        $area = Area::query()->create($request->safe()->only('name'));
        $area->supervisors()->sync($request->validated('supervisor_ids', []));

        return to_route('teknisi.master.areas.index')->with('status', 'Kawasan berhasil ditambahkan.');
    }

    public function edit(Area $area): View
    {
        return view('teknisi.master-data.areas.form', [
            'area' => $area,
            'supervisors' => $this->supervisors(),
            'selectedSupervisors' => $area->supervisors()->pluck('users.id')->all(),
        ]);
    }

    public function update(AreaRequest $request, Area $area): RedirectResponse
    {
        $area->update($request->safe()->only('name'));
        $area->supervisors()->sync($request->validated('supervisor_ids', []));

        return to_route('teknisi.master.areas.index')->with('status', 'Kawasan berhasil diperbarui.');
    }

    private function supervisors()
    {
        return User::query()
            ->where('role', Role::PengawasKawasan->value)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }
}
