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

    /** Menerima data checkout (sudah divalidasi), menerbitkan tiket, dan membalas JSON berisi tautan e-tiket. */
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $booking = $this->ticketingService->createBooking($request->validated());

        return response()->json([
            'message' => 'Tiket elektronik berhasil diterbitkan.',
            'booking' => $booking,
            'ticket_url' => route('bookings.show', ['bookingCode' => $booking['booking_code']]),
        ], 201);
    }

    /** Menampilkan satu e-tiket berdasarkan kode pemesanan; 404 bila kode tidak ditemukan. */
    public function show(string $bookingCode): View
    {
        $booking = $this->ticketingService->findBooking($bookingCode);

        abort_if($booking === null, 404);

        return view('ticketing.ticket', [
            'booking' => $booking,
        ]);
    }
}
