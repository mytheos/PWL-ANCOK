<?php

namespace App\Http\Controllers;

use App\Services\StadiumTicketingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /** Menerima layanan tiket lewat injeksi dependensi. */
    public function __construct(
        private readonly StadiumTicketingService $ticketingService,
    ) {}

    /** Menampilkan halaman simulasi pembayaran beserta hitung mundur 15 menit. */
    public function show(string $bookingCode): View
    {
        $booking = $this->ticketingService->findBooking($bookingCode);

        abort_if($booking === null, 404);
        abort_if((int) ($booking['user_id'] ?? 0) !== (int) auth()->id(), 403, 'Anda tidak memiliki izin untuk mengakses pembayaran ini.');

        return view('ticketing.payment', [
            'booking' => $booking,
        ]);
    }

    /** Mengonfirmasi pembayaran simulasi untuk mengubah status pemesanan menjadi lunas. */
    public function confirm(Request $request, string $bookingCode): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => [
                'nullable',
                'string',
                Rule::in([
                    'Transfer Bank Virtual',
                    'Dompet Digital',
                    'Kartu Debit atau Kredit',
                    'Virtual Account',
                    'QRIS',
                ]),
            ],
        ], [
            'payment_method.in' => 'Pilih metode pembayaran simulasi yang tersedia.',
        ]);

        try {
            $booking = $this->ticketingService->confirmPayment(
                $bookingCode,
                (int) auth()->id(),
                $validated['payment_method'] ?? null,
            );
        } catch (ValidationException $exception) {
            return redirect()
                ->route('payments.show', ['bookingCode' => $bookingCode])
                ->withErrors($exception->errors());
        }

        return redirect()
            ->route('bookings.show', ['bookingCode' => $booking['booking_code']])
            ->with('status', 'Pembayaran simulasi berhasil dikonfirmasi. Tiket elektronik Anda sudah lunas.');
    }

    /** Membatalkan pemesanan yang masih menunggu pembayaran dan langsung melepaskan kursi. */
    public function cancel(string $bookingCode): RedirectResponse
    {
        try {
            $booking = $this->ticketingService->cancelPendingBooking($bookingCode, (int) auth()->id());
        } catch (ValidationException $exception) {
            return redirect()
                ->route('payments.show', ['bookingCode' => $bookingCode])
                ->withErrors($exception->errors());
        }

        return redirect()
            ->route('bookings.index')
            ->with('status', "Pemesanan {$booking['booking_code']} dibatalkan dan kursi kembali tersedia.");
    }
}
