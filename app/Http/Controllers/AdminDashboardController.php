<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /** Menampilkan halaman awal dasbor admin. */
    public function index(): View
    {
        return view('admin.dashboard');
    }
}
