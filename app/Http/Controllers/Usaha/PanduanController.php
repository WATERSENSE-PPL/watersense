<?php

namespace App\Http\Controllers\Usaha;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;

class PanduanController extends Controller
{
    public function index()
    {
        $teknisi = User::where('role', Role::TeknisiOperasional->value)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('usaha.panduan.index', [
            'c' => config('panduan_usaha'),
            'teknisi' => $teknisi,
        ]);
    }
}
