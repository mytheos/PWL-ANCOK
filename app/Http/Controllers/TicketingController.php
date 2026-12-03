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

    /** Halaman utama: memuat laga, sektor, dan kursi terjual untuk laga yang dipilih lewat ?pertandingan=slug, lalu menampilkannya. */
    public function index(Request $request): View
    {
        $matchSlug = $request->query('pertandingan');
        $state = $this->ticketingService->getTicketingState(
            is_string($matchSlug) ? $matchSlug : null,
        );

        return view('ticketing.index', [
            'state' => $state,
        ]);
    }
}
