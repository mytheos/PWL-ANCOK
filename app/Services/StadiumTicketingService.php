<?php

namespace App\Services;

use App\Models\BookedSeat;
use App\Models\Booking;
use App\Models\MatchSectorPrice;
use App\Models\StadiumMatch;
use App\Models\StadiumSector;
use App\Models\User;
use App\Support\StadiumCatalogData;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class StadiumTicketingService
{
    private const int SERVICE_FEE = 10000;

    private ?bool $databaseAvailable = null;

    /** Mengecek apakah tabel dan data laga sudah tersedia; bila belum, layanan memakai katalog bawaan dan sesi. */
    public function isDatabaseReady(): bool
    {
        if ($this->databaseAvailable !== null) {
            return $this->databaseAvailable;
        }

        try {
            $ready = StadiumMatch::query()->exists()
                && StadiumSector::query()->exists();

            $this->databaseAvailable = $ready;
        } catch (Throwable) {
            $this->databaseAvailable = false;
        }

        return $this->databaseAvailable;
    }

    /**
     * Marks expired pending bookings as expired and releases their seats (is_active = NULL).
     */
    public function expireStaleBookings(?int $matchId = null): int
    {
        return DB::transaction(function () use ($matchId): int {
            $expiredIds = Booking::query()
                ->when($matchId !== null, static fn ($query) => $query->where('match_id', $matchId))
                ->where('status', 'pending')
                ->where('expires_at', '<=', now())
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id');

            if ($expiredIds->isEmpty()) {
                return 0;
            }

            Booking::query()
                ->whereIn('id', $expiredIds)
                ->update(['status' => 'expired']);

            BookedSeat::query()
                ->whereIn('booking_id', $expiredIds)
                ->update(['is_active' => null]);

            return $expiredIds->count();
        });
    }

    /**
     * Menyusun seluruh data halaman pemesanan: daftar laga, laga aktif, sektor berharga, kursi terjual, dan tiket terbaru.
     *
     * @return array{
     *     matches: list<array<string, mixed>>,
     *     activeMatch: array<string, mixed>,
     *     sectors: list<array<string, mixed>>,
     *     occupiedSeats: array<string, true>,
     *     recentBookings: list<array<string, mixed>>,
     *     storageMode: string,
     * }
     */
    public function getTicketingState(?string $matchSlug = null, bool $previewOnly = false): array
    {
        if ($this->isDatabaseReady()) {
            if (! $previewOnly) {
                $this->expireStaleBookings();
            }

            $matches = StadiumMatch::query()
                ->when(! $previewOnly, fn ($query) => $query->whereIn('status', ['upcoming', 'ongoing']))
                ->orderByDesc('is_featured')
                ->orderBy('kickoff_at')
                ->get();

            if ($matches->isEmpty()) {
                $matches = StadiumMatch::query()
                    ->orderByDesc('is_featured')
                    ->orderBy('kickoff_at')
                    ->get();
            }

            $activeModel = $matches->firstWhere('slug', $matchSlug) ?? $matches->firstOrFail();
            $activeModel->load('sectorPrices.sector');

            $priceBySectorId = $activeModel->sectorPrices
                ->keyBy('sector_id');

            $sectors = StadiumSector::query()
                ->orderBy('code')
                ->get()
                ->map(static function (StadiumSector $sector) use ($priceBySectorId): array {
                    $priceRecord = $priceBySectorId->get($sector->id);

                    return self::formatSector($sector, $priceRecord?->price ?? $sector->default_price);
                })
                ->values()
                ->all();

            $occupiedSeats = [];
            if ($previewOnly) {
                $bookedSeats = $activeModel->bookedSeats()
                    ->whereHas('booking', static fn ($query) => $query->where('status', 'paid'))
                    ->with('sector:id,code')
                    ->get(['sector_id', 'row_label', 'seat_number']);
            } else {
                $activeModel->load('activeBookedSeats.sector');
                $bookedSeats = $activeModel->activeBookedSeats;
            }
            foreach ($bookedSeats as $bookedSeat) {
                if ($bookedSeat->sector === null) {
                    continue;
                }
                $occupiedSeats[$this->seatKey(
                    $bookedSeat->sector->code,
                    (int) $bookedSeat->row_label,
                    $bookedSeat->seat_number,
                )] = true;
            }

            return [
                'matches' => $matches->map(fn (StadiumMatch $match): array => $this->formatMatch($match))->values()->all(),
                'activeMatch' => $this->formatMatch($activeModel),
                'sectors' => $sectors,
                'occupiedSeats' => $occupiedSeats,
                'recentBookings' => $previewOnly ? [] : $this->getRecentBookings(),
                'storageMode' => 'database',
            ];
        }

        $matches = StadiumCatalogData::matches();
        $activeMatch = collect($matches)->firstWhere('slug', $matchSlug) ?? $matches[0];
        $sectors = StadiumCatalogData::sectorsForMatch((int) $activeMatch['id']);

        if ($previewOnly) {
            return [
                'matches' => $matches,
                'activeMatch' => $activeMatch,
                'sectors' => $sectors,
                'occupiedSeats' => [],
                'recentBookings' => [],
                'storageMode' => 'session',
            ];
        }

        $occupiedSeats = [];
        foreach (StadiumCatalogData::initialOccupiedSeats((int) $activeMatch['id']) as $seat) {
            $occupiedSeats[$this->seatKey($seat['sector_code'], $seat['row_number'], $seat['seat_number'])] = true;
        }

        foreach ($this->getSessionBookings() as $booking) {
            if ((int) ($booking['match']['id'] ?? 0) !== (int) $activeMatch['id']) {
                continue;
            }

            if (in_array($booking['status'] ?? 'paid', ['expired', 'cancelled'], true)) {
                continue;
            }

            if (($booking['status'] ?? 'paid') === 'pending' && isset($booking['expires_at']) && now()->greaterThanOrEqualTo($booking['expires_at'])) {
                continue;
            }

            foreach ($booking['seats'] ?? [] as $seat) {
                $occupiedSeats[$this->seatKey(
                    (string) $seat['sector_code'],
                    (int) $seat['row_number'],
                    (int) $seat['seat_number'],
                )] = true;
            }
        }

        return [
            'matches' => $matches,
            'activeMatch' => $activeMatch,
            'sectors' => $sectors,
            'occupiedSeats' => $occupiedSeats,
            'recentBookings' => $this->getRecentBookings(),
            'storageMode' => 'session',
        ];
    }

    /**
     * Memvalidasi pilihan kursi lalu menerbitkan tiket; di basis data memakai transaksi agar kursi tidak terjual dua kali.
     *
     * @param  array{
     *     match_slug: string,
     *     sector_code: string,
     *     row_number: int,
     *     seat_number: int,
     *     ticket_count: int,
     *     buyer_name: string,
     *     buyer_email: string,
     *     buyer_phone: string,
     *     payment_method: string,
     * }  $payload
     * @return array<string, mixed>
     */
    public function createBooking(array $payload, string $initialStatus = 'pending'): array
    {
        $state = $this->getTicketingState($payload['match_slug']);
        $match = $state['activeMatch'];

        if ($match['slug'] !== $payload['match_slug']) {
            throw ValidationException::withMessages([
                'match_slug' => 'Pertandingan yang dipilih tidak ditemukan.',
            ]);
        }

        if (in_array($match['status'] ?? 'upcoming', ['finished', 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'match_slug' => 'Pertandingan ini tidak lagi membuka pemesanan tiket.',
            ]);
        }

        $sector = collect($state['sectors'])->firstWhere('code', $payload['sector_code']);
        if ($sector === null) {
            throw ValidationException::withMessages([
                'sector_code' => 'Sektor tribun yang dipilih tidak tersedia.',
            ]);
        }

        $ticketCount = (int) $payload['ticket_count'];
        $rowNumber = (int) $payload['row_number'];
        $startSeat = (int) $payload['seat_number'];
        $endSeat = $startSeat + $ticketCount - 1;

        if ($rowNumber < 1 || $rowNumber > (int) $sector['rows_count']) {
            throw ValidationException::withMessages([
                'row_number' => 'Nomor baris di luar kapasitas sektor ini.',
            ]);
        }

        if ($startSeat < 1 || $endSeat > (int) $sector['seats_per_row']) {
            throw ValidationException::withMessages([
                'seat_number' => 'Nomor kursi tidak mencukupi untuk jumlah tiket bersebelahan yang dipilih.',
            ]);
        }

        $seatNumbers = range($startSeat, $endSeat);
        foreach ($seatNumbers as $seatNumber) {
            $key = $this->seatKey((string) $sector['code'], $rowNumber, $seatNumber);
            if (isset($state['occupiedSeats'][$key])) {
                throw ValidationException::withMessages([
                    'seat_number' => "Kursi nomor {$seatNumber} pada baris {$rowNumber} sudah terjual. Silakan pilih kursi lain.",
                ]);
            }
        }

        $bookingCode = 'TKT-'.strtoupper(Str::random(6));

        if ($this->isDatabaseReady()) {
            try {
                $bookingModel = DB::transaction(function () use (
                    $payload,
                    $match,
                    $sector,
                    $seatNumbers,
                    $rowNumber,
                    $ticketCount,
                    $bookingCode,
                    $initialStatus,
                ): Booking {
                    $lockedMatch = StadiumMatch::query()
                        ->where('id', $match['id'])
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (! in_array($lockedMatch->status, ['upcoming', 'ongoing'], true)) {
                        throw ValidationException::withMessages([
                            'match_slug' => 'Pertandingan ini tidak lagi membuka pemesanan tiket.',
                        ]);
                    }

                    $this->expireStaleBookings($lockedMatch->id);

                    $sectorModel = StadiumSector::query()
                        ->where('id', $sector['id'])
                        ->firstOrFail();

                    $unitPrice = MatchSectorPrice::query()
                        ->where('match_id', $lockedMatch->id)
                        ->where('sector_id', $sectorModel->id)
                        ->value('price') ?? $sectorModel->default_price;

                    $totalAmount = ($unitPrice * $ticketCount) + self::SERVICE_FEE;

                    $alreadyTaken = BookedSeat::query()
                        ->where('match_id', $lockedMatch->id)
                        ->where('sector_id', $sectorModel->id)
                        ->where('row_label', (string) $rowNumber)
                        ->whereIn('seat_number', $seatNumbers)
                        ->where('is_active', 1)
                        ->lockForUpdate()
                        ->exists();

                    if ($alreadyTaken) {
                        throw ValidationException::withMessages([
                            'seat_number' => 'Kursi yang dipilih baru saja dipesan oleh penonton lain.',
                        ]);
                    }

                    $userId = auth()->id();
                    if ($userId === null) {
                        $user = User::query()->firstOrCreate(
                            ['email' => $payload['buyer_email']],
                            [
                                'name' => $payload['buyer_name'],
                                'phone' => $payload['buyer_phone'],
                                'password' => Hash::make(Str::random(16)),
                                'role' => 'supporter',
                            ],
                        );
                        $userId = $user->id;
                    }

                    $booking = Booking::query()->create([
                        'booking_code' => $bookingCode,
                        'user_id' => $userId,
                        'match_id' => $lockedMatch->id,
                        'total_amount' => $totalAmount,
                        'status' => $initialStatus,
                        'payment_method' => $payload['payment_method'],
                        'expires_at' => now()->addMinutes(15),
                        'paid_at' => $initialStatus === 'paid' ? now() : null,
                    ]);

                    foreach ($seatNumbers as $seatNumber) {
                        BookedSeat::query()->create([
                            'booking_id' => $booking->id,
                            'match_id' => $lockedMatch->id,
                            'sector_id' => $sectorModel->id,
                            'row_label' => (string) $rowNumber,
                            'seat_number' => $seatNumber,
                            'price' => $unitPrice,
                            'is_active' => 1,
                        ]);
                    }

                    return $booking->load(['user', 'match', 'seats.sector']);
                });

                $formatted = $this->formatDatabaseBooking($bookingModel);
                $this->rememberSessionBooking($formatted);

                return $formatted;
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'seat_number' => 'Kursi yang dipilih baru saja dipesan oleh penonton lain.',
                ]);
            }
        }

        $unitPrice = (int) $sector['price'];
        $totalPrice = ($unitPrice * $ticketCount) + self::SERVICE_FEE;
        $expiresAt = now()->addMinutes(15);

        $booking = [
            'user_id' => auth()->id(),
            'booking_code' => $bookingCode,
            'buyer_name' => $payload['buyer_name'],
            'buyer_email' => $payload['buyer_email'],
            'buyer_phone' => $payload['buyer_phone'],
            'payment_method' => $payload['payment_method'],
            'ticket_count' => $ticketCount,
            'unit_price' => $unitPrice,
            'service_fee' => self::SERVICE_FEE,
            'total_amount' => $totalPrice,
            'total_price' => $totalPrice,
            'status' => $initialStatus,
            'expires_at' => $expiresAt->toIso8601String(),
            'expires_at_label' => $expiresAt->format('d M Y · H:i').' WIB',
            'paid_at' => $initialStatus === 'paid' ? now()->toIso8601String() : null,
            'paid_at_label' => $initialStatus === 'paid' ? now()->format('d M Y · H:i').' WIB' : null,
            'checked_in_at' => null,
            'checked_in_at_label' => null,
            'created_at_label' => now()->format('d M Y · H:i').' WIB',
            'match' => $match,
            'sector' => $sector,
            'seats' => array_map(
                static fn (int $seatNumber): array => [
                    'sector_code' => (string) $sector['code'],
                    'row_label' => (string) $rowNumber,
                    'row_number' => $rowNumber,
                    'seat_number' => $seatNumber,
                    'price' => $unitPrice,
                ],
                $seatNumbers,
            ),
        ];

        $this->rememberSessionBooking($booking);

        return $booking;
    }

    /**
     * Mengonfirmasi pembayaran simulasi untuk pemesanan yang masih menunggu pembayaran.
     *
     * @return array<string, mixed>
     */
    public function confirmPayment(string $bookingCode, int $userId, ?string $paymentMethod = null): array
    {
        $normalized = strtoupper(trim($bookingCode));

        if ($this->isDatabaseReady()) {
            $bookingModel = DB::transaction(function () use ($normalized, $userId, $paymentMethod): Booking {
                $booking = Booking::query()
                    ->with(['user', 'match', 'seats.sector'])
                    ->where('booking_code', $normalized)
                    ->lockForUpdate()
                    ->first();

                abort_if($booking === null, 404);
                abort_if((int) $booking->user_id !== $userId, 403, 'Anda tidak memiliki izin untuk membayar pemesanan ini.');

                if (in_array($booking->status, ['paid', 'expired'], true)) {
                    return $booking;
                }

                if ($booking->status !== 'pending') {
                    throw ValidationException::withMessages([
                        'booking_code' => 'Pemesanan ini tidak dalam status menunggu pembayaran.',
                    ]);
                }

                $paidAt = now();
                if ($booking->expires_at !== null && $booking->expires_at->lessThanOrEqualTo($paidAt)) {
                    $booking->update(['status' => 'expired']);
                    $booking->seats()->update(['is_active' => null]);

                    return $booking;
                }

                $booking->update([
                    'status' => 'paid',
                    'paid_at' => $paidAt,
                    'payment_method' => $paymentMethod ?: $booking->payment_method,
                ]);

                return $booking->fresh(['user', 'match', 'seats.sector']);
            });

            if ($bookingModel->status === 'expired') {
                throw ValidationException::withMessages([
                    'booking_code' => 'Batas waktu pembayaran 15 menit telah habis dan kursi sudah dilepaskan.',
                ]);
            }

            $formatted = $this->formatDatabaseBooking($bookingModel);
            $this->rememberSessionBooking($formatted);

            return $formatted;
        }

        $bookings = $this->getSessionBookings();
        $found = collect($bookings)->firstWhere('booking_code', $normalized);
        abort_if($found === null, 404);
        abort_if((int) ($found['user_id'] ?? 0) !== $userId, 403, 'Anda tidak memiliki izin untuk membayar pemesanan ini.');

        if (($found['status'] ?? 'paid') === 'paid') {
            return $found;
        }

        if (($found['status'] ?? 'pending') === 'pending' && isset($found['expires_at']) && now()->greaterThanOrEqualTo($found['expires_at'])) {
            $found['status'] = 'expired';
            $this->rememberSessionBooking($found);

            throw ValidationException::withMessages([
                'booking_code' => 'Batas waktu pembayaran 15 menit telah habis dan kursi sudah dilepaskan.',
            ]);
        }

        $found['status'] = 'paid';
        $found['paid_at'] = now()->toIso8601String();
        $found['paid_at_label'] = now()->format('d M Y · H:i').' WIB';
        if ($paymentMethod !== null && $paymentMethod !== '') {
            $found['payment_method'] = $paymentMethod;
        }

        $this->rememberSessionBooking($found);

        return $found;
    }

    /**
     * Membatalkan pemesanan berstatus menunggu bayar dan langsung melepaskan kuncian kursi.
     *
     * @return array<string, mixed>
     */
    public function cancelPendingBooking(string $bookingCode, int $userId): array
    {
        $normalized = strtoupper(trim($bookingCode));

        if ($this->isDatabaseReady()) {
            $bookingModel = DB::transaction(function () use ($normalized, $userId): Booking {
                $booking = Booking::query()
                    ->with(['user', 'match', 'seats.sector'])
                    ->where('booking_code', $normalized)
                    ->lockForUpdate()
                    ->first();

                abort_if($booking === null, 404);
                abort_if((int) $booking->user_id !== $userId, 403, 'Anda tidak memiliki izin untuk membatalkan pemesanan ini.');

                if ($booking->status !== 'pending') {
                    throw ValidationException::withMessages([
                        'booking_code' => 'Hanya pemesanan yang masih menunggu pembayaran yang dapat dibatalkan.',
                    ]);
                }

                $booking->update(['status' => 'cancelled']);
                BookedSeat::query()
                    ->where('booking_id', $booking->id)
                    ->update(['is_active' => null]);

                return $booking->fresh(['user', 'match', 'seats.sector']);
            });

            $formatted = $this->formatDatabaseBooking($bookingModel);
            $this->rememberSessionBooking($formatted);

            return $formatted;
        }

        $found = collect($this->getSessionBookings())->firstWhere('booking_code', $normalized);
        abort_if($found === null, 404);
        abort_if((int) ($found['user_id'] ?? 0) !== $userId, 403, 'Anda tidak memiliki izin untuk membatalkan pemesanan ini.');

        if (($found['status'] ?? 'pending') !== 'pending') {
            throw ValidationException::withMessages([
                'booking_code' => 'Hanya pemesanan yang masih menunggu pembayaran yang dapat dibatalkan.',
            ]);
        }

        $found['status'] = 'cancelled';
        $this->rememberSessionBooking($found);

        return $found;
    }

    /**
     * Mencari satu tiket berdasarkan kode, dari basis data lebih dulu lalu dari sesi.
     *
     * @return array<string, mixed>|null
     */
    public function findBooking(string $bookingCode): ?array
    {
        $normalized = strtoupper(trim($bookingCode));

        if ($this->isDatabaseReady()) {
            $this->expireStaleBookings();

            $booking = Booking::query()
                ->with(['user', 'match', 'seats.sector'])
                ->where('booking_code', $normalized)
                ->first();

            if ($booking !== null) {
                return $this->formatDatabaseBooking($booking);
            }
        }

        return collect($this->getSessionBookings())
            ->firstWhere('booking_code', $normalized);
    }

    /**
     * Mengambil tiket terbaru untuk riwayat dan lencana "Tiket saya".
     *
     * @return list<array<string, mixed>>
     */
    public function getRecentBookings(): array
    {
        $userId = auth()->id();
        if ($userId === null) {
            return [];
        }

        if ($this->isDatabaseReady()) {
            $this->expireStaleBookings();

            $bookings = Booking::query()
                ->with(['user', 'match', 'seats.sector'])
                ->where('user_id', $userId)
                ->latest()
                ->limit(10)
                ->get();

            return $bookings->map(fn (Booking $booking): array => $this->formatDatabaseBooking($booking))->values()->all();
        }

        return collect($this->getSessionBookings())
            ->filter(static fn (array $item): bool => (int) ($item['user_id'] ?? 0) === (int) $userId)
            ->values()
            ->all();
    }

    /** Membuat kunci unik kursi dengan format sektor-baris-kursi untuk pencarian cepat kursi terjual. */
    private function seatKey(string $sectorCode, int $rowNumber, int $seatNumber): string
    {
        return sprintf('%s-%d-%d', $sectorCode, $rowNumber, $seatNumber);
    }

    /**
     * Membaca tiket yang tersimpan di sesi pengguna.
     *
     * @return list<array<string, mixed>>
     */
    private function getSessionBookings(): array
    {
        $bookings = session()->get('stadium_bookings', []);

        return is_array($bookings) ? array_values($bookings) : [];
    }

    /**
     * Menyimpan tiket baru di sesi (maksimal 10 terbaru) agar muncul di riwayat.
     *
     * @param  array<string, mixed>  $booking
     */
    private function rememberSessionBooking(array $booking): void
    {
        $existing = collect($this->getSessionBookings())
            ->reject(static fn (array $item): bool => ($item['booking_code'] ?? '') === $booking['booking_code'])
            ->prepend($booking)
            ->take(10)
            ->values()
            ->all();

        session()->put('stadium_bookings', $existing);
    }

    /**
     * Mengubah model sektor dan harga laga menjadi larik siap kirim ke JS.
     *
     * @return array<string, mixed>
     */
    private static function formatSector(StadiumSector $sector, int $price): array
    {
        return [
            'id' => $sector->id,
            'code' => $sector->code,
            'name' => $sector->name,
            'tribune' => $sector->tribune,
            'tier_label' => $sector->tier_label,
            'access_gate' => $sector->gate_code,
            'gate_code' => $sector->gate_code,
            'price' => $price,
            'rows_count' => $sector->total_rows,
            'total_rows' => $sector->total_rows,
            'seats_per_row' => $sector->seats_per_row,
            'angle_start' => $sector->angle_start,
            'angle_end' => $sector->angle_end,
        ];
    }

    /**
     * Mengubah model laga menjadi larik siap kirim ke JS.
     *
     * @return array<string, mixed>
     */
    private function formatMatch(StadiumMatch $match): array
    {
        return [
            'id' => $match->id,
            'slug' => $match->slug,
            'home_team' => $match->home_team,
            'home_short' => $match->home_short,
            'home_color' => $match->home_color,
            'away_team' => $match->away_team,
            'away_short' => $match->away_short,
            'away_color' => $match->away_color,
            'competition' => $match->competition,
            'stadium_name' => $match->stadium_name,
            'city' => $match->city,
            'kickoff_label' => $match->kickoff_label,
            'kickoff_at' => $match->kickoff_at?->toIso8601String(),
            'status' => $match->status,
            'is_featured' => $match->is_featured,
        ];
    }

    /**
     * Mengubah model pemesanan menjadi larik yang dipakai view tiket dan riwayat.
     *
     * @return array<string, mixed>
     */
    private function formatDatabaseBooking(Booking $booking): array
    {
        $firstSeat = $booking->seats->first();
        $sectorModel = $firstSeat?->sector;
        $unitPrice = $firstSeat?->price ?? 0;

        return [
            'user_id' => $booking->user_id,
            'booking_code' => $booking->booking_code,
            'buyer_name' => $booking->user?->name ?? 'Penonton',
            'buyer_email' => $booking->user?->email ?? '-',
            'buyer_phone' => $booking->user?->phone ?? '-',
            'payment_method' => $booking->payment_method,
            'ticket_count' => $booking->seats->count(),
            'unit_price' => $unitPrice,
            'service_fee' => self::SERVICE_FEE,
            'total_amount' => $booking->total_amount,
            'total_price' => $booking->total_amount,
            'status' => $booking->status,
            'expires_at' => $booking->expires_at?->toIso8601String(),
            'expires_at_label' => $booking->expires_at !== null ? $booking->expires_at->format('d M Y · H:i').' WIB' : null,
            'paid_at' => $booking->paid_at?->toIso8601String(),
            'paid_at_label' => $booking->paid_at !== null ? $booking->paid_at->format('d M Y · H:i').' WIB' : null,
            'checked_in_at' => $booking->checked_in_at?->toIso8601String(),
            'checked_in_at_label' => $booking->checked_in_at !== null ? $booking->checked_in_at->format('d M Y · H:i').' WIB' : null,
            'created_at_label' => $booking->created_at !== null ? $booking->created_at->format('d M Y · H:i').' WIB' : null,
            'match' => $this->formatMatch($booking->match),
            'sector' => $sectorModel !== null
                ? self::formatSector($sectorModel, $unitPrice)
                : [
                    'id' => 0,
                    'code' => '00',
                    'name' => '-',
                    'tribune' => '-',
                    'tier_label' => '-',
                    'access_gate' => '-',
                    'gate_code' => '-',
                    'price' => $unitPrice,
                    'rows_count' => 1,
                    'total_rows' => 1,
                    'seats_per_row' => 1,
                    'angle_start' => 0.0,
                    'angle_end' => 0.0,
                ],
            'seats' => $booking->seats->map(static fn (BookedSeat $seat): array => [
                'sector_code' => $seat->sector?->code ?? '00',
                'row_label' => $seat->row_label,
                'row_number' => (int) $seat->row_label,
                'seat_number' => $seat->seat_number,
                'price' => $seat->price,
            ])->values()->all(),
        ];
    }
}
