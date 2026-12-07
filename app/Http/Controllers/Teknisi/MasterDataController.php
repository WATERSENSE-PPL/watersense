<?php

namespace App\Http\Controllers\Teknisi;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Business;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function index(): View
    {
        return view('teknisi.master-data.index', [
            'areaCount' => Area::query()->count(),
            'businessCount' => Business::query()->count(),
        ]);
    }
}
