<?php

namespace App\Http\Controllers;

use App\Services\StadiumTicketingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketingController extends Controller
{
    /** Menerima layanan tiket lewat injeksi dependensi. */
    public function __construct(
        private readonly StadiumTicketingService $ticketingService,
    ) {}

    /** Halaman awal: menampilkan landing page untuk tamu, atau langsung peta pemesanan bila sudah masuk. */
    public function index(Request $request): View
    {
        $state = $this->loadState($request);

        if (! auth()->check()) {
            return view('ticketing.landing', [
                'state' => $state,
            ]);
        }

        return view('ticketing.index', [
            'state' => $state,
        ]);
    }

    /** Halaman peta dua dimensi dan pratinjau stadion tiga dimensi yang dapat diakses publik. */
    public function stadium(Request $request): View
    {
        return view('ticketing.index', [
            'state' => $this->loadState($request),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadState(Request $request): array
    {
        $matchSlug = $request->query('pertandingan');

        return $this->ticketingService->getTicketingState(
            is_string($matchSlug) ? $matchSlug : null,
        );
    }
}
