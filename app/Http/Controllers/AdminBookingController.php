<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\StadiumMatch;
use App\Services\StadiumTicketingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminBookingController extends Controller
{
    /** Menerima layanan tiket untuk memperbarui status kedaluwarsa sebelum daftar dimuat. */
    public function __construct(
        private readonly StadiumTicketingService $ticketingService,
    ) {}

    /** Menampilkan daftar seluruh pemesanan tiket dengan filter status, pertandingan, dan pencarian kode/pembeli. */
    public function index(Request $request): View
    {
        $this->ticketingService->expireStaleBookings();

        $statusFilter = $request->query('status', 'all');
        $matchFilter = $request->query('match_id');
        $search = trim((string) $request->query('q', ''));

        $allowedStatuses = ['pending', 'paid', 'expired', 'cancelled'];
        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = 'all';
        }

        $query = Booking::query()
            ->with(['user', 'match', 'seats.sector'])
            ->when($statusFilter !== 'all', static fn ($builder) => $builder->where('status', $statusFilter))
            ->when(is_numeric($matchFilter), static fn ($builder) => $builder->where('match_id', (int) $matchFilter))
            ->when($search !== '', static function ($builder) use ($search): void {
                $builder->where(static function ($nested) use ($search): void {
                    $nested->where('booking_code', 'like', "%{$search}%")
                        ->orWhereHas('user', static function ($userQuery) use ($search): void {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest();

        $bookings = $query->paginate(15)->withQueryString();
        $matches = StadiumMatch::query()->orderBy('kickoff_at')->get();

        $statusCounts = [
            'all' => Booking::query()->count(),
            'paid' => Booking::query()->where('status', 'paid')->count(),
            'pending' => Booking::query()->where('status', 'pending')->count(),
            'expired' => Booking::query()->where('status', 'expired')->count(),
            'cancelled' => Booking::query()->where('status', 'cancelled')->count(),
        ];

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'matches' => $matches,
            'statusFilter' => $statusFilter,
            'matchFilter' => is_numeric($matchFilter) ? (int) $matchFilter : null,
            'search' => $search,
            'statusCounts' => $statusCounts,
        ]);
    }
}
