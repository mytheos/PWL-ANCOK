<?php

namespace App\Http\Controllers;

use App\Models\CheckinLog;
use App\Models\StadiumMatch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCheckinController extends Controller
{
    /** Menampilkan riwayat seluruh pemindaian tiket di gerbang dengan filter status, pertandingan, dan pencarian kode atau petugas. */
    public function index(Request $request): View
    {
        $statusFilter = $request->query('status', 'all');
        $matchFilter = $request->query('match_id');
        $search = trim((string) $request->query('q', ''));

        if (! in_array($statusFilter, ['valid', 'already_used', 'invalid'], true)) {
            $statusFilter = 'all';
        }

        $logs = CheckinLog::query()
            ->with(['booking.match', 'booking.user', 'booking.seats.sector', 'officer'])
            ->when($statusFilter !== 'all', static fn ($query) => $query->where('status', $statusFilter))
            ->when(is_numeric($matchFilter), static fn ($query) => $query->whereHas(
                'booking',
                static fn ($booking) => $booking->where('match_id', (int) $matchFilter),
            ))
            ->when($search !== '', static function ($query) use ($search): void {
                $query->where(static function ($nested) use ($search): void {
                    $nested->where('scanned_code', 'like', "%{$search}%")
                        ->orWhereHas('officer', static fn ($officer) => $officer->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('scanned_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $statusCounts = [
            'all' => CheckinLog::query()->count(),
            'valid' => CheckinLog::query()->where('status', 'valid')->count(),
            'already_used' => CheckinLog::query()->where('status', 'already_used')->count(),
            'invalid' => CheckinLog::query()->where('status', 'invalid')->count(),
        ];

        return view('admin.checkins.index', [
            'logs' => $logs,
            'matches' => StadiumMatch::query()->orderBy('kickoff_at')->get(),
            'statusFilter' => $statusFilter,
            'matchFilter' => is_numeric($matchFilter) ? (int) $matchFilter : null,
            'search' => $search,
            'statusCounts' => $statusCounts,
        ]);
    }
}
