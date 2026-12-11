<?php

namespace Tests\Feature;

use App\Models\BookedSeat;
use App\Models\Booking;
use App\Models\CheckinLog;
use App\Models\MatchSectorPrice;
use App\Models\StadiumMatch;
use App\Models\StadiumSector;
use App\Models\User;
use App\Support\StadiumCatalogData;
use Database\Seeders\StadiumSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StadiumDatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_demo_users_sectors_matches_and_prices(): void
    {
        $this->seed(StadiumSeeder::class);

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('stadium_sectors', 12);
        $this->assertDatabaseCount('matches', 3);
        $this->assertDatabaseCount('match_sector_prices', 36);

        $this->assertDatabaseHas('users', ['email' => 'admin@arenatiket.id', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'gate@arenatiket.id', 'role' => 'gate_officer']);
        $this->assertDatabaseHas('users', ['email' => 'suporter@arenatiket.id', 'role' => 'supporter']);
    }

    public function test_database_booking_prevents_double_booking_and_preserves_price_snapshot(): void
    {
        $this->seed(StadiumSeeder::class);

        $supporter = User::query()->where('role', 'supporter')->firstOrFail();
        $this->actingAs($supporter);

        $match = StadiumMatch::query()->where('slug', 'persija-vs-persib')->firstOrFail();
        $freeSeat = $this->findFreeSeatNumber($match->id, '05', 19);

        $payload = [
            'match_slug' => 'persija-vs-persib',
            'sector_code' => '05',
            'row_number' => 19,
            'seat_number' => $freeSeat,
            'ticket_count' => 1,
            'buyer_name' => 'Suporter Uji',
            'buyer_email' => 'suporter-uji@contoh.id',
            'buyer_phone' => '081234567899',
            'payment_method' => 'Transfer Bank Virtual',
        ];

        $this->postJson(route('bookings.store'), $payload)
            ->assertCreated()
            ->assertJsonPath('booking.total_amount', 460000);

        $this->postJson(route('bookings.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['seat_number']);

        $match = StadiumMatch::query()->where('slug', 'persija-vs-persib')->firstOrFail();
        $sector = StadiumSector::query()->where('code', '05')->firstOrFail();

        // Admin raises sector price after purchase; existing booked seat snapshot must stay 450000.
        MatchSectorPrice::query()
            ->where('match_id', $match->id)
            ->where('sector_id', $sector->id)
            ->update(['price' => 550000]);

        $bookedSeat = BookedSeat::query()
            ->where('match_id', $match->id)
            ->where('sector_id', $sector->id)
            ->where('row_label', '19')
            ->where('seat_number', $freeSeat)
            ->firstOrFail();

        $this->assertSame(450000, $bookedSeat->price);
    }

    public function test_expired_pending_booking_releases_seat_via_nullable_is_active_and_lazy_expiration(): void
    {
        $this->seed(StadiumSeeder::class);

        $match = StadiumMatch::query()->where('slug', 'persija-vs-persib')->firstOrFail();
        $sector = StadiumSector::query()->where('code', '05')->firstOrFail();
        $supporter = User::query()->where('role', 'supporter')->firstOrFail();
        $freeSeat = $this->findFreeSeatNumber($match->id, '05', 19);

        $expiredBooking = Booking::query()->create([
            'booking_code' => 'TKT-EXP001',
            'user_id' => $supporter->id,
            'match_id' => $match->id,
            'total_amount' => 460000,
            'status' => 'pending',
            'payment_method' => 'Transfer Bank Virtual',
            'expires_at' => now()->subMinute(),
        ]);

        BookedSeat::query()->create([
            'booking_id' => $expiredBooking->id,
            'match_id' => $match->id,
            'sector_id' => $sector->id,
            'row_label' => '19',
            'seat_number' => $freeSeat,
            'price' => 450000,
            'is_active' => 1,
        ]);

        // Direct duplicate active insert must fail at DB unique index level.
        $this->expectException(UniqueConstraintViolationException::class);
        try {
            BookedSeat::query()->create([
                'booking_id' => $expiredBooking->id,
                'match_id' => $match->id,
                'sector_id' => $sector->id,
                'row_label' => '19',
                'seat_number' => $freeSeat,
                'price' => 450000,
                'is_active' => 1,
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            // Re-booking through the service runs lazy expiration (is_active -> NULL) and succeeds.
            $response = $this->actingAs($supporter)->postJson(route('bookings.store'), [
                'match_slug' => 'persija-vs-persib',
                'sector_code' => '05',
                'row_number' => 19,
                'seat_number' => $freeSeat,
                'ticket_count' => 1,
                'buyer_name' => 'Pembeli Baru',
                'buyer_email' => 'baru@contoh.id',
                'buyer_phone' => '081234567800',
                'payment_method' => 'Dompet Digital',
            ]);

            $response->assertCreated();

            $expiredBooking->refresh();
            $this->assertSame('expired', $expiredBooking->status);
            $this->assertDatabaseHas('booked_seats', [
                'booking_id' => $expiredBooking->id,
                'is_active' => null,
            ]);

            throw $exception;
        }
    }

    public function test_database_seat_map_and_checkout_follow_paid_and_active_pending_bookings(): void
    {
        $this->seed(StadiumSeeder::class);

        $match = StadiumMatch::query()->where('slug', 'persija-vs-persib')->firstOrFail();
        $supporter = User::query()->where('role', 'supporter')->firstOrFail();
        $seat = StadiumCatalogData::initialOccupiedSeats($match->id)[0];
        $seatKey = "{$seat['sector_code']}-{$seat['row_number']}-{$seat['seat_number']}";
        $stadium = route('ticketing.stadium', ['pertandingan' => $match->slug]);
        $payload = $seat + [
            'match_slug' => $match->slug,
            'ticket_count' => 1,
            'buyer_name' => $supporter->name,
            'buyer_email' => $supporter->email,
            'buyer_phone' => $supporter->phone,
            'payment_method' => 'QRIS',
        ];
        $paidSeats = ['05-19-14' => true];

        $this->actingAs($supporter)->get($stadium)
            ->assertOk()
            ->assertViewHas('state.occupiedSeats', $paidSeats);

        $this->postJson(route('bookings.store'), array_replace($payload, [
            'sector_code' => '05', 'row_number' => 19, 'seat_number' => 14,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['seat_number']);

        $bookingCode = $this->postJson(route('bookings.store'), $payload)
            ->assertCreated()
            ->assertJsonPath('booking.status', 'pending')
            ->json('booking.booking_code');

        $this->get($stadium)->assertViewHas(
            'state.occupiedSeats',
            fn (array $seats): bool => count($seats) === 2 && isset($seats[$seatKey], $seats['05-19-14']),
        );
        $this->postJson(route('bookings.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['seat_number']);

        $booking = Booking::query()->where('booking_code', $bookingCode)->firstOrFail();
        $booking->update(['expires_at' => now()->subSecond()]);

        $this->get($stadium)->assertViewHas('state.occupiedSeats', $paidSeats);
        $this->assertSame('expired', $booking->fresh()->status);
        $this->postJson(route('bookings.store'), $payload)->assertCreated();
    }

    public function test_checkin_logs_support_valid_and_invalid_audit_records(): void
    {
        $this->seed(StadiumSeeder::class);

        $officer = User::query()->where('role', 'gate_officer')->firstOrFail();
        $booking = Booking::query()->firstOrFail();

        $validLog = CheckinLog::query()->create([
            'booking_id' => $booking->id,
            'officer_id' => $officer->id,
            'scanned_code' => $booking->booking_code,
            'status' => 'valid',
            'notes' => 'Tiket valid di Gate Utama',
            'scanned_at' => now(),
        ]);

        $invalidLog = CheckinLog::query()->create([
            'booking_id' => null,
            'officer_id' => $officer->id,
            'scanned_code' => 'TKT-PALSU9',
            'status' => 'invalid',
            'notes' => 'Kode tiket tidak ditemukan',
            'scanned_at' => now(),
        ]);

        $this->assertSame($booking->id, $validLog->booking->id);
        $this->assertNull($invalidLog->booking_id);
        $this->assertSame($officer->id, $invalidLog->officer->id);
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
