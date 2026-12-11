<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CheckinLog;
use App\Models\StadiumMatch;
use App\Services\StadiumTicketingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GateCheckinController extends Controller
{
    /** Menerima layanan tiket agar status kedaluwarsa diperbarui sebelum validasi. */
    public function __construct(
        private readonly StadiumTicketingService $ticketingService,
    ) {}

    /** Menampilkan halaman pemeriksaan tiket untuk petugas pintu masuk beserta log terbaru. */
    public function index(Request $request): View
    {
        $matches = StadiumMatch::query()
            ->orderByDesc('is_featured')
            ->orderBy('kickoff_at')
            ->get();

        $selectedMatch = $request->has('match_id')
            ? $matches->firstWhere('id', $request->integer('match_id'))
            : $matches->first();
        abort_if($request->has('match_id') && $selectedMatch === null, 404);

        $tickets = $selectedMatch === null
            ? collect()
            : $selectedMatch->bookings()
                ->where('status', 'paid')
                ->select(['id', 'booking_code', 'checked_in_at'])
                ->withCount('seats')
                ->orderBy('booking_code')
                ->get();
        $stats = [
            'total' => $tickets->sum('seats_count'),
            'checked_in' => $tickets->whereNotNull('checked_in_at')->sum('seats_count'),
        ];

        $recentLogs = CheckinLog::query()
            ->with(['booking.match', 'booking.user', 'booking.seats.sector', 'officer'])
            ->latest('scanned_at')
            ->latest('id')
            ->limit(20)
            ->get();

        return view('gate.checkin', [
            'matches' => $matches,
            'selectedMatch' => $selectedMatch,
            'tickets' => $tickets,
            'stats' => $stats,
            'recentLogs' => $recentLogs,
        ]);
    }

    /** Memvalidasi kode tiket di pintu masuk stadion dan mencatat hasilnya ke checkin_logs. */
    public function verify(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'match_id' => ['required', 'integer', 'exists:matches,id'],
            'booking_code' => ['required', 'string', 'max:30'],
        ], [
            'match_id.required' => 'Pilih pertandingan terlebih dahulu.',
            'booking_code.required' => 'Pilih tiket atau pindai QR terlebih dahulu.',
        ]);

        $matchId = (int) $validated['match_id'];
        $this->ticketingService->expireStaleBookings($matchId);

        $code = strtoupper(trim($validated['booking_code']));
        $officerId = (int) auth()->id();

        $result = DB::transaction(function () use ($code, $matchId, $officerId): array {
            $match = StadiumMatch::query()->sharedLock()->findOrFail($matchId);
            $booking = Booking::query()
                ->with(['user', 'seats.sector'])
                ->where('booking_code', $code)
                ->where('match_id', $matchId)
                ->lockForUpdate()
                ->first();

            $scannedAt = now();

            if ($booking === null) {
                CheckinLog::query()->create([
                    'booking_id' => null,
                    'officer_id' => $officerId,
                    'scanned_code' => $code,
                    'status' => 'invalid',
                    'notes' => 'Kode tiket tidak ditemukan untuk pertandingan yang dipilih.',
                    'scanned_at' => $scannedAt,
                ]);

                return [
                    'status' => 'invalid',
                    'title' => 'Tidak Valid',
                    'message' => "Kode {$code} tidak terdaftar untuk pertandingan yang dipilih.",
                    'scanned_code' => $code,
                    'booking' => null,
                ];
            }

            $booking->setRelation('match', $match);

            if ($match->status === 'cancelled' || $booking->status !== 'paid') {
                $statusReason = match (true) {
                    $match->status === 'cancelled' => 'Pertandingan telah dibatalkan. Check-in ditutup.',
                    $booking->status === 'pending' => 'Tiket masih berstatus menunggu pembayaran.',
                    $booking->status === 'expired' => 'Tiket sudah kedaluwarsa karena melewati batas waktu bayar.',
                    $booking->status === 'cancelled' => 'Pemesanan tiket ini telah dibatalkan.',
                    default => "Status tiket tidak aktif ({$booking->status}).",
                };

                CheckinLog::query()->create([
                    'booking_id' => $booking->id,
                    'officer_id' => $officerId,
                    'scanned_code' => $code,
                    'status' => 'invalid',
                    'notes' => $statusReason,
                    'scanned_at' => $scannedAt,
                ]);

                return [
                    'status' => 'invalid',
                    'title' => 'Tidak Valid',
                    'message' => $statusReason,
                    'scanned_code' => $code,
                    'booking' => $this->serializeBookingSummary($booking),
                ];
            }

            if ($booking->checked_in_at !== null) {
                $previousTime = $booking->checked_in_at->format('d M Y · H:i:s').' WIB';

                CheckinLog::query()->create([
                    'booking_id' => $booking->id,
                    'officer_id' => $officerId,
                    'scanned_code' => $code,
                    'status' => 'already_used',
                    'notes' => "Tiket sudah dipakai check-in pada {$previousTime}.",
                    'scanned_at' => $scannedAt,
                ]);

                return [
                    'status' => 'already_used',
                    'title' => 'Sudah Dipakai',
                    'message' => "Tiket sudah digunakan sebelumnya pada {$previousTime}. Tolak masuk ulang.",
                    'scanned_code' => $code,
                    'booking' => $this->serializeBookingSummary($booking),
                ];
            }

            $booking->update([
                'checked_in_at' => $scannedAt,
            ]);

            CheckinLog::query()->create([
                'booking_id' => $booking->id,
                'officer_id' => $officerId,
                'scanned_code' => $code,
                'status' => 'valid',
                'notes' => 'Tiket valid, penonton diizinkan masuk stadion.',
                'scanned_at' => $scannedAt,
            ]);

            return [
                'status' => 'valid',
                'title' => 'Lolos',
                'message' => 'Tiket lunas dan valid. Penonton dipersilakan masuk.',
                'scanned_code' => $code,
                'booking' => $this->serializeBookingSummary($booking->fresh(['user', 'match', 'seats.sector'])),
            ];
        });

        if ($request->expectsJson()) {
            return response()->json($result, $result['status'] === 'valid' ? 200 : 422);
        }

        return redirect()
            ->route('gate.index', ['match_id' => $matchId])
            ->with('checkin_result', $result);
    }

    /**
     * Ringkas data pemesanan untuk tampilan kartu hasil check-in.
     *
     * @return array<string, mixed>
     */
    private function serializeBookingSummary(Booking $booking): array
    {
        $firstSector = $booking->seats->first()?->sector;

        return [
            'booking_code' => $booking->booking_code,
            'buyer_name' => $booking->user?->name ?? 'Penonton',
            'match_title' => $booking->match !== null
                ? "{$booking->match->home_team} vs {$booking->match->away_team}"
                : '-',
            'kickoff_label' => $booking->match?->kickoff_label ?? '-',
            'sector_name' => $firstSector?->name ?? '-',
            'sector_code' => $firstSector?->code ?? '-',
            'gate_code' => $firstSector?->gate_code ?? '-',
            'checked_in_at_label' => $booking->checked_in_at?->format('d M Y · H:i:s').' WIB',
            'seats' => $booking->seats->map(static fn ($seat): string => sprintf(
                'S%s · B%s · K%d',
                $seat->sector?->code ?? '00',
                $seat->row_label,
                $seat->seat_number,
            ))->values()->all(),
        ];
    }
}
