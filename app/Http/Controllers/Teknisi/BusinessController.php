<?php

namespace App\Http\Controllers\Teknisi;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\BusinessRequest;
use App\Models\Area;
use App\Models\Business;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BusinessController extends Controller
{
    public function index(): View
    {
        return view('teknisi.master-data.businesses.index', [
            'businesses' => Business::query()
                ->with(['area', 'owner'])
                ->withCount(['tanks', 'devices'])
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('teknisi.master-data.businesses.form', [
            'business' => new Business,
            'areas' => Area::query()->orderBy('name')->get(['id', 'name']),
            'owners' => $this->owners(),
        ]);
    }

    public function store(BusinessRequest $request): RedirectResponse
    {
        Business::query()->create($request->validated());

        return to_route('teknisi.master.businesses.index')->with('status', 'Usaha berhasil ditambahkan.');
    }

    public function edit(Business $business): View
    {
        return view('teknisi.master-data.businesses.form', [
            'business' => $business->load(['area', 'owner']),
            'areas' => Area::query()->orderBy('name')->get(['id', 'name']),
            'owners' => $this->owners(),
        ]);
    }

    public function update(BusinessRequest $request, Business $business): RedirectResponse
    {
        $business->update($request->validated());

        return to_route('teknisi.master.businesses.index')->with('status', 'Usaha berhasil diperbarui.');
    }

    private function owners()
    {
        return User::query()
            ->where('role', Role::PelakuUsaha->value)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }
}
