<?php

namespace App\Http\Controllers;

use App\Services\StadiumTicketingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketingController extends Controller
{
    /** Menerima layanan tiket lewat injeksi dependensi. */
    public function __construct(
        private readonly StadiumTicketingService $ticketingService,
    ) {}

    /** Halaman awal publik dan beranda untuk pengguna yang sudah masuk. */
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user()?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $state = $this->loadState($request);

        if (! auth()->check()) {
            return view('ticketing.landing', [
                'state' => $state,
            ]);
        }

        return view('ticketing.index', [
            'state' => $state,
            'previewOnly' => false,
        ]);
    }

    /** Halaman peta dua dimensi dan pratinjau stadion tiga dimensi yang dapat diakses publik. */
    public function stadium(Request $request): View
    {
        $previewOnly = $request->user()?->isAdmin() ?? false;

        return view('ticketing.index', [
            'state' => $this->loadState($request, $previewOnly),
            'previewOnly' => $previewOnly,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadState(Request $request, bool $previewOnly = false): array
    {
        $matchSlug = $request->query('pertandingan');

        return $this->ticketingService->getTicketingState(
            is_string($matchSlug) ? $matchSlug : null,
            $previewOnly,
        );
    }
}
