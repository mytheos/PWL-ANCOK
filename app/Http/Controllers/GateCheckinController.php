<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class GateCheckinController extends Controller
{
    /** Menampilkan halaman awal pemeriksaan tiket untuk petugas pintu masuk. */
    public function index(): View
    {
        return view('gate.checkin');
    }
}
