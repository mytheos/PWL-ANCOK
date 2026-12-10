<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Services\StadiumTicketingService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class BookingController extends Controller
{
    /** Menerima layanan tiket lewat injeksi dependensi. */
    public function __construct(
        private readonly StadiumTicketingService $ticketingService,
    ) {}

    /** Halaman riwayat: menampilkan tiket terbaru milik sesi ini. */
    public function index(): View
    {
        return view('ticketing.history', [
            'bookings' => $this->ticketingService->getRecentBookings(),
        ]);
    }

    /** Menerima data checkout (sudah divalidasi), mengunci kursi selama 15 menit, dan mengarahkan ke simulasi bayar. */
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $booking = $this->ticketingService->createBooking($request->validated(), 'pending');

        return response()->json([
            'message' => 'Kursi dikunci selama 15 menit. Silakan lanjutkan pembayaran simulasi.',
            'booking' => $booking,
            'payment_url' => route('payments.show', ['bookingCode' => $booking['booking_code']]),
            'ticket_url' => route('bookings.show', ['bookingCode' => $booking['booking_code']]),
        ], 201);
    }

    /** Menampilkan satu e-tiket berdasarkan kode pemesanan; 404 bila tidak ada, 403 bila milik pengguna lain. */
    public function show(string $bookingCode): View
    {
        $booking = $this->ticketingService->findBooking($bookingCode);

        abort_if($booking === null, 404);
        abort_if((int) ($booking['user_id'] ?? 0) !== (int) auth()->id(), 403, 'Anda tidak memiliki izin untuk melihat tiket ini.');

        return view('ticketing.ticket', [
            'booking' => $booking,
        ]);
    }
}
