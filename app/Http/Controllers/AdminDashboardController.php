<?php

namespace App\Http\Controllers;

use App\Models\BookedSeat;
use App\Models\Booking;
use App\Models\StadiumMatch;
use App\Models\StadiumSector;
use App\Services\StadiumTicketingService;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /** Menerima layanan tiket untuk membersihkan kuncian kedaluwarsa sebelum menghitung metrik. */
    public function __construct(
        private readonly StadiumTicketingService $ticketingService,
    ) {}

    /** Menampilkan ringkasan metrik penjualan, okupansi sektor, dan daftar laga terbaru. */
    public function index(): View
    {
        $this->ticketingService->expireStaleBookings();

        $totalRevenue = (int) Booking::query()->where('status', 'paid')->sum('total_amount');
        $paidBookingsCount = Booking::query()->where('status', 'paid')->count();
        $pendingBookingsCount = Booking::query()->where('status', 'pending')->count();
        $checkedInCount = Booking::query()->where('status', 'paid')->whereNotNull('checked_in_at')->count();

        $soldSeatsCount = BookedSeat::query()
            ->whereHas('booking', static fn ($query) => $query->where('status', 'paid'))
            ->count();

        $sectors = StadiumSector::query()->orderBy('code')->get();
        $stadiumCapacity = (int) $sectors->sum(
            static fn (StadiumSector $sector): int => $sector->total_rows * $sector->seats_per_row,
        );

        $matches = StadiumMatch::query()
            ->withCount([
                'activeBookedSeats',
                'bookings as paid_bookings_count' => static fn ($query) => $query->where('status', 'paid'),
            ])
            ->withSum([
                'bookings as paid_revenue' => static fn ($query) => $query->where('status', 'paid'),
            ], 'total_amount')
            ->orderByDesc('is_featured')
            ->orderBy('kickoff_at')
            ->get();

        $featuredMatch = $matches->first();
        $sectorOccupancy = [];

        if ($featuredMatch !== null) {
            $activeBySector = BookedSeat::query()
                ->selectRaw('sector_id, COUNT(*) as total')
                ->where('match_id', $featuredMatch->id)
                ->where('is_active', 1)
                ->groupBy('sector_id')
                ->pluck('total', 'sector_id');

            foreach ($sectors as $sector) {
                $capacity = max(1, $sector->total_rows * $sector->seats_per_row);
                $occupied = (int) ($activeBySector[$sector->id] ?? 0);
                $sectorOccupancy[] = [
                    'code' => $sector->code,
                    'name' => $sector->name,
                    'tribune' => $sector->tribune,
                    'occupied' => $occupied,
                    'capacity' => $capacity,
                    'percent' => round(($occupied / $capacity) * 100, 1),
                ];
            }
        }

        $totalActiveSeats = (int) $matches->sum('active_booked_seats_count');
        $totalAllMatchesCapacity = max(1, $stadiumCapacity * max(1, $matches->count()));
        $overallOccupancyPercent = round(($totalActiveSeats / $totalAllMatchesCapacity) * 100, 1);

        $recentBookings = Booking::query()
            ->with(['user', 'match', 'seats'])
            ->latest()
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'metrics' => [
                'total_revenue' => $totalRevenue,
                'paid_bookings_count' => $paidBookingsCount,
                'pending_bookings_count' => $pendingBookingsCount,
                'sold_seats_count' => $soldSeatsCount,
                'checked_in_count' => $checkedInCount,
                'matches_count' => $matches->count(),
                'stadium_capacity' => $stadiumCapacity,
                'overall_occupancy_percent' => $overallOccupancyPercent,
            ],
            'featuredMatch' => $featuredMatch,
            'sectorOccupancy' => $sectorOccupancy,
            'matches' => $matches,
            'recentBookings' => $recentBookings,
        ]);
    }
}
