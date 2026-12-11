<?php

namespace Tests\Feature;

use App\Models\BookedSeat;
use App\Models\Booking;
use App\Models\CheckinLog;
use App\Models\StadiumMatch;
use App\Models\StadiumSector;
use App\Models\User;
use App\Support\StadiumCatalogData;
use Database\Seeders\StadiumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_supporter_checkout_locks_seat_as_pending_and_payment_confirmation_marks_paid(): void
    {
        $this->seed(StadiumSeeder::class);

        $supporter = User::query()->where('role', 'supporter')->firstOrFail();
        $match = StadiumMatch::query()->where('slug', 'persija-vs-persib')->firstOrFail();
        $freeSeat = $this->findFreeSeatNumber($match->id, '05', 19);

        $createResponse = $this->actingAs($supporter)->postJson(route('bookings.store'), [
            'match_slug' => 'persija-vs-persib',
            'sector_code' => '05',
            'row_number' => 19,
            'seat_number' => $freeSeat,
            'ticket_count' => 1,
            'buyer_name' => $supporter->name,
            'buyer_email' => $supporter->email,
            'buyer_phone' => $supporter->phone,
            'payment_method' => 'Virtual Account',
        ]);

        $createResponse->assertCreated();
        $createResponse->assertJsonPath('booking.status', 'pending');

        $bookingCode = (string) $createResponse->json('booking.booking_code');

        $this->actingAs($supporter)
            ->get(route('payments.show', ['bookingCode' => $bookingCode]))
            ->assertOk()
            ->assertSee('Menunggu pembayaran')
            ->assertSee($bookingCode);

        $this->actingAs($supporter)
            ->post(route('payments.confirm', ['bookingCode' => $bookingCode]), [
                'payment_method' => 'QRIS',
            ])
            ->assertRedirect(route('bookings.show', ['bookingCode' => $bookingCode]));

        $booking = Booking::query()->where('booking_code', $bookingCode)->firstOrFail();
        $this->assertSame('paid', $booking->status);
        $this->assertSame('QRIS', $booking->payment_method);
        $this->assertNotNull($booking->paid_at);

        $this->actingAs($supporter)
            ->get(route('bookings.show', ['bookingCode' => $bookingCode]))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Belum check-in');
    }

    public function test_expired_pending_payment_cannot_be_confirmed_and_releases_seat(): void
    {
        $this->seed(StadiumSeeder::class);

        $supporter = User::query()->where('role', 'supporter')->firstOrFail();
        $match = StadiumMatch::query()->where('slug', 'persija-vs-persib')->firstOrFail();
        $sector = StadiumSector::query()->where('code', '05')->firstOrFail();
        $freeSeat = $this->findFreeSeatNumber($match->id, '05', 19);

        $booking = Booking::query()->create([
            'booking_code' => 'TKT-EXP999',
            'user_id' => $supporter->id,
            'match_id' => $match->id,
            'total_amount' => 460000,
            'status' => 'pending',
            'payment_method' => 'Virtual Account',
            'expires_at' => now()->subMinutes(2),
        ]);

        BookedSeat::query()->create([
            'booking_id' => $booking->id,
            'match_id' => $match->id,
            'sector_id' => $sector->id,
            'row_label' => '19',
            'seat_number' => $freeSeat,
            'price' => 450000,
            'is_active' => 1,
        ]);

        $this->actingAs($supporter)
            ->post(route('payments.confirm', ['bookingCode' => 'TKT-EXP999']), [
                'payment_method' => 'QRIS',
            ])
            ->assertRedirect(route('payments.show', ['bookingCode' => 'TKT-EXP999']))
            ->assertSessionHasErrors(['booking_code']);

        $booking->refresh();
        $this->assertSame('expired', $booking->status);
        $this->assertDatabaseHas('booked_seats', [
            'booking_id' => $booking->id,
            'is_active' => null,
        ]);
    }

    public function test_supporter_can_cancel_pending_booking_and_release_seat(): void
    {
        $this->seed(StadiumSeeder::class);

        $supporter = User::query()->where('role', 'supporter')->firstOrFail();
        $match = StadiumMatch::query()->where('slug', 'persija-vs-persib')->firstOrFail();
        $freeSeat = $this->findFreeSeatNumber($match->id, '05', 19);

        $payload = [
            'match_slug' => 'persija-vs-persib',
            'sector_code' => '05',
            'row_number' => 19,
            'seat_number' => $freeSeat,
            'ticket_count' => 1,
            'buyer_name' => $supporter->name,
            'buyer_email' => $supporter->email,
            'buyer_phone' => $supporter->phone,
            'payment_method' => 'QRIS',
        ];
        $createResponse = $this->actingAs($supporter)->postJson(route('bookings.store'), $payload)->assertCreated();

        $bookingCode = (string) $createResponse->json('booking.booking_code');

        $this->actingAs($supporter)
            ->post(route('payments.cancel', ['bookingCode' => $bookingCode]))
            ->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', [
            'booking_code' => $bookingCode,
            'status' => 'cancelled',
        ]);
        $this->assertDatabaseHas('booked_seats', [
            'booking_id' => Booking::query()->where('booking_code', $bookingCode)->value('id'),
            'is_active' => null,
        ]);

        $this->get(route('ticketing.stadium', ['pertandingan' => $match->slug]))
            ->assertViewHas('state.occupiedSeats', ['05-19-14' => true]);
        $this->postJson(route('bookings.store'), $payload)->assertCreated();
    }

    public function test_gate_officer_checkin_validates_paid_ticket_rejects_rescan_and_rejects_invalid(): void
    {
        $this->seed(StadiumSeeder::class);

        $officer = User::query()->where('role', 'gate_officer')->firstOrFail();
        $supporter = User::query()->where('role', 'supporter')->firstOrFail();
        $paidBooking = Booking::query()->where('status', 'paid')->firstOrFail();
        $match = $paidBooking->match;
        $otherBooking = Booking::query()->where('status', 'paid')->where('match_id', '!=', $match->id)->firstOrFail();
        $secondSeat = $paidBooking->seats()->firstOrFail()->replicate();
        $secondSeat->seat_number++;
        $secondSeat->save();
        $matchSelection = ['match_id' => $match->id];

        $pendingBooking = Booking::query()->create([
            'booking_code' => 'TKT-UNPAID',
            'user_id' => $supporter->id,
            'match_id' => $match->id,
            'total_amount' => 460000,
            'status' => 'pending',
            'payment_method' => 'QRIS',
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->actingAs($officer)
            ->get(route('gate.index', $matchSelection))
            ->assertOk()
            ->assertViewHas('stats', ['total' => 2, 'checked_in' => 0])
            ->assertSee($paidBooking->booking_code)
            ->assertDontSee($otherBooking->booking_code)
            ->assertDontSee($pendingBooking->booking_code);

        $this->post(route('gate.verify'), $matchSelection + ['booking_code' => strtolower($paidBooking->booking_code)])
            ->assertRedirect(route('gate.index', $matchSelection))
            ->assertSessionHas('checkin_result.status', 'valid');

        $paidBooking->refresh();
        $this->assertNotNull($paidBooking->checked_in_at);
        $this->get(route('gate.index', $matchSelection))
            ->assertViewHas('stats', ['total' => 2, 'checked_in' => 2]);

        // 2. Second scan of same ticket returns already_used.
        $this->actingAs($officer)
            ->post(route('gate.verify'), $matchSelection + ['booking_code' => $paidBooking->booking_code])
            ->assertRedirect(route('gate.index', $matchSelection))
            ->assertSessionHas('checkin_result.status', 'already_used');

        // 3. Pending (unpaid) ticket returns invalid.
        $this->actingAs($officer)
            ->post(route('gate.verify'), $matchSelection + ['booking_code' => $pendingBooking->booking_code])
            ->assertRedirect(route('gate.index', $matchSelection))
            ->assertSessionHas('checkin_result.status', 'invalid');

        // 4. Unknown ticket code returns invalid with null booking_id.
        $this->actingAs($officer)
            ->post(route('gate.verify'), $matchSelection + ['booking_code' => 'TKT-PALSU9'])
            ->assertRedirect(route('gate.index', $matchSelection))
            ->assertSessionHas('checkin_result.status', 'invalid');

        $this->postJson(route('gate.verify'), $matchSelection + ['booking_code' => $otherBooking->booking_code])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'invalid')
            ->assertJsonPath('booking', null);
        $this->assertNull($otherBooking->fresh()->checked_in_at);

        $this->assertSame(5, CheckinLog::query()->count());

        // Non-gate roles cannot post to gate.verify.
        $this->actingAs($supporter)
            ->post(route('gate.verify'), ['booking_code' => 'TKT-DEMO01'])
            ->assertForbidden();
    }

    public function test_gate_disables_checkin_for_a_cancelled_match_and_records_rejection(): void
    {
        $this->seed(StadiumSeeder::class);

        $officer = User::query()->where('role', 'gate_officer')->firstOrFail();
        $booking = Booking::query()->where('status', 'paid')->firstOrFail();
        $match = $booking->match;
        $selection = ['match_id' => $match->id];
        $page = route('gate.index', $selection);
        $form = $selection + ['booking_code' => $booking->booking_code];

        $this->actingAs($officer)->get($page)
            ->assertOk()
            ->assertSee('id="gate-ticket-select"', false)
            ->assertSee($booking->booking_code);

        $match->update(['status' => 'cancelled']);

        $this->get($page)
            ->assertOk()
            ->assertViewHas('stats', ['total' => 1, 'checked_in' => 0])
            ->assertSee('Pertandingan telah dibatalkan. Check-in ditutup.')
            ->assertDontSee('id="gate-ticket-select"', false)
            ->assertDontSee('id="scan-form"', false);

        $this->post(route('gate.verify'), $form)
            ->assertRedirect($page)
            ->assertSessionHas('checkin_result.status', 'invalid');
        $this->postJson(route('gate.verify'), $form)
            ->assertUnprocessable()
            ->assertJsonPath('status', 'invalid')
            ->assertJsonPath('booking.booking_code', $booking->booking_code);

        $this->assertNull($booking->fresh()->checked_in_at);
        $this->assertDatabaseCount('checkin_logs', 2);
        $this->assertDatabaseHas('checkin_logs', [
            'booking_id' => $booking->id,
            'officer_id' => $officer->id,
            'scanned_code' => $booking->booking_code,
            'status' => 'invalid',
            'notes' => 'Pertandingan telah dibatalkan. Check-in ditutup.',
        ]);
        $this->assertDatabaseMissing('checkin_logs', ['booking_id' => $booking->id, 'status' => 'valid']);
    }

    public function test_admin_can_view_dashboard_manage_matches_and_prices_and_filter_bookings(): void
    {
        $this->seed(StadiumSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $supporter = User::query()->where('role', 'supporter')->firstOrFail();
        $sectors = StadiumSector::query()->orderBy('code')->get();

        // Non-admin blocked from admin routes.
        $this->actingAs($supporter)->get(route('admin.matches.index'))->assertForbidden();
        $this->actingAs($supporter)->get(route('admin.bookings.index'))->assertForbidden();

        // Dashboard renders real metrics.
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dasbor Pengelola Stadion')
            ->assertSee('PERSIJA vs PERSIB');

        // Create new match with custom prices.
        $sectorPrices = [];
        foreach ($sectors as $sector) {
            $sectorPrices[$sector->id] = $sector->code === '05' ? 600000 : $sector->default_price;
        }
        $sector06 = $sectors->firstWhere('code', '06');
        $sectorPrices[$sector06->id] = 710000;

        $this->actingAs($admin)
            ->post(route('admin.matches.store'), [
                'home_team' => 'Persebaya Surabaya',
                'home_short' => 'PRB',
                'home_color' => '#15803D',
                'away_team' => 'Arema FC',
                'away_short' => 'ARE',
                'away_color' => '#1D4ED8',
                'competition' => 'Liga 1 Indonesia',
                'stadium_name' => 'Stadion Gelora Bung Tomo',
                'city' => 'Surabaya',
                'kickoff_at' => '2026-12-20 19:30:00',
                'kickoff_label' => 'Min, 20 Des 2026 · 19:30 WIB',
                'status' => 'upcoming',
                'is_featured' => '0',
                'sector_prices' => $sectorPrices,
            ])
            ->assertRedirect(route('admin.matches.index'));

        $createdMatch = StadiumMatch::query()
            ->where('home_team', 'Persebaya Surabaya')
            ->firstOrFail();

        // New match immediately appears on supporter stadium page.
        $this->actingAs($supporter)
            ->get(route('ticketing.stadium', ['pertandingan' => $createdMatch->slug]))
            ->assertOk()
            ->assertSee('Persebaya Surabaya')
            ->assertSee('Arema FC');

        // Update sector 05 price and verify it updates.
        $sector05 = $sectors->firstWhere('code', '05');
        $this->actingAs($admin)
            ->put(route('admin.matches.update', $createdMatch), [
                'home_team' => 'Persebaya Surabaya',
                'home_short' => 'PRB',
                'home_color' => '#15803D',
                'away_team' => 'Arema FC',
                'away_short' => 'ARE',
                'away_color' => '#1D4ED8',
                'competition' => 'Liga 1 Indonesia',
                'stadium_name' => 'Stadion Gelora Bung Tomo',
                'city' => 'Surabaya',
                'kickoff_at' => '2026-12-20 19:30:00',
                'kickoff_label' => 'Min, 20 Des 2026 · 19:30 WIB',
                'status' => 'upcoming',
                'is_featured' => '0',
                'sector_prices' => [$sector05->id => 725000],
            ])
            ->assertRedirect(route('admin.matches.index'));

        $this->assertDatabaseHas('match_sector_prices', [
            'match_id' => $createdMatch->id,
            'sector_id' => $sector05->id,
            'price' => 725000,
        ]);
        $this->assertDatabaseHas('match_sector_prices', [
            'match_id' => $createdMatch->id,
            'sector_id' => $sector06->id,
            'price' => 710000,
        ]);

        // Match with existing bookings cannot be deleted.
        $bookedMatch = StadiumMatch::query()->where('slug', 'persija-vs-persib')->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('admin.matches.destroy', $bookedMatch))
            ->assertRedirect(route('admin.matches.index'))
            ->assertSessionHasErrors(['delete']);
        $this->assertDatabaseHas('matches', ['id' => $bookedMatch->id]);

        // Match with zero bookings can be deleted cleanly.
        $this->actingAs($admin)
            ->delete(route('admin.matches.destroy', $createdMatch))
            ->assertRedirect(route('admin.matches.index'));
        $this->assertDatabaseMissing('matches', ['id' => $createdMatch->id]);

        // Admin bookings list filters by status and search query.
        $demoBooking = Booking::query()->where('status', 'paid')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.bookings.index', ['status' => 'paid', 'q' => $demoBooking->booking_code]))
            ->assertOk()
            ->assertSee($demoBooking->booking_code);
    }

    private function findFreeSeatNumber(int $matchId, string $sectorCode, int $rowNumber): int
    {
        $occupied = collect(StadiumCatalogData::initialOccupiedSeats($matchId))
            ->map(static fn (array $seat): string => "{$seat['sector_code']}-{$seat['row_number']}-{$seat['seat_number']}")
            ->flip();

        $seat = 1;
        while ($occupied->has("{$sectorCode}-{$rowNumber}-{$seat}") || $seat === 14) {
            $seat++;
        }

        return $seat;
    }
}
