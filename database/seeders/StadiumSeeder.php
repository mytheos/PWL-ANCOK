<?php

namespace Database\Seeders;

use App\Models\BookedSeat;
use App\Models\Booking;
use App\Models\MatchSectorPrice;
use App\Models\StadiumMatch;
use App\Models\StadiumSector;
use App\Models\User;
use App\Support\StadiumCatalogData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StadiumSeeder extends Seeder
{
    public function run(): void
    {
        $supporter = User::query()->updateOrCreate(
            ['email' => 'suporter@arenatiket.id'],
            [
                'name' => 'Penonton Terdaftar',
                'phone' => '081234567890',
                'password' => Hash::make('password'),
                'role' => 'supporter',
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'gate@arenatiket.id'],
            [
                'name' => 'Petugas Gate Utama',
                'phone' => '081234567891',
                'password' => Hash::make('password'),
                'role' => 'gate_officer',
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'admin@arenatiket.id'],
            [
                'name' => 'Admin ArenaTiket',
                'phone' => '081234567892',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ],
        );

        $sectorsByCode = [];
        foreach (StadiumCatalogData::baseSectors() as $sectorData) {
            $tribune = match (true) {
                in_array($sectorData['code'], ['01', '02', '03'], true) => 'Utara',
                in_array($sectorData['code'], ['04', '05', '06'], true) => 'Timur',
                in_array($sectorData['code'], ['07', '08', '09'], true) => 'Selatan',
                default => 'Barat',
            };

            $sector = StadiumSector::query()->updateOrCreate(
                ['code' => $sectorData['code']],
                [
                    'name' => $sectorData['name'],
                    'tribune' => $tribune,
                    'gate_code' => $sectorData['access_gate'],
                    'tier_label' => $sectorData['tier_label'],
                    'row_start' => '1',
                    'row_end' => (string) $sectorData['rows_count'],
                    'total_rows' => $sectorData['rows_count'],
                    'seats_per_row' => $sectorData['seats_per_row'],
                    'default_price' => $sectorData['price'],
                    'angle_start' => $sectorData['angle_start'],
                    'angle_end' => $sectorData['angle_end'],
                ],
            );

            $sectorsByCode[$sector->code] = $sector;
        }

        foreach (StadiumCatalogData::matches() as $matchData) {
            $match = StadiumMatch::query()->updateOrCreate(
                ['slug' => $matchData['slug']],
                [
                    ...collect($matchData)->except('id')->all(),
                    'status' => 'upcoming',
                ],
            );

            foreach (StadiumCatalogData::sectorsForMatch((int) $matchData['id']) as $sectorData) {
                $sector = $sectorsByCode[$sectorData['code']];

                MatchSectorPrice::query()->updateOrCreate(
                    [
                        'match_id' => $match->id,
                        'sector_id' => $sector->id,
                    ],
                    [
                        'price' => $sectorData['price'],
                    ],
                );
            }

            if ($match->bookings()->doesntExist()) {
                $sampleSector = $sectorsByCode['05'] ?? reset($sectorsByCode);

                if ($sampleSector instanceof StadiumSector) {
                    $sectorPrice = MatchSectorPrice::query()
                        ->where('match_id', $match->id)
                        ->where('sector_id', $sampleSector->id)
                        ->value('price') ?? $sampleSector->default_price;

                    $booking = Booking::query()->create([
                        'booking_code' => 'TKT-DEMO0'.$match->id,
                        'user_id' => $supporter->id,
                        'match_id' => $match->id,
                        'total_amount' => $sectorPrice + 10000,
                        'status' => 'paid',
                        'payment_method' => 'Transfer Bank Virtual',
                        'expires_at' => now()->addMinutes(15),
                        'paid_at' => now(),
                    ]);

                    BookedSeat::query()->create([
                        'booking_id' => $booking->id,
                        'match_id' => $match->id,
                        'sector_id' => $sampleSector->id,
                        'row_label' => '19',
                        'seat_number' => 14,
                        'price' => $sectorPrice,
                        'is_active' => 1,
                    ]);
                }
            }
        }
    }
}
