<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveMatchRequest;
use App\Models\MatchSectorPrice;
use App\Models\StadiumMatch;
use App\Models\StadiumSector;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminMatchController extends Controller
{
    /** Menampilkan daftar seluruh jadwal pertandingan beserta jumlah penjualan dan rentang harga sektor. */
    public function index(): View
    {
        $matches = StadiumMatch::query()
            ->with('sectorPrices')
            ->withCount([
                'bookings',
                'bookings as paid_bookings_count' => static fn ($query) => $query->where('status', 'paid'),
                'activeBookedSeats',
            ])
            ->orderByDesc('is_featured')
            ->orderBy('kickoff_at')
            ->get();

        return view('admin.matches.index', [
            'matches' => $matches,
        ]);
    }

    /** Menampilkan formulir tambah jadwal pertandingan dan penetapan harga 12 sektor. */
    public function create(): View
    {
        $sectors = StadiumSector::query()->orderBy('code')->get();

        return view('admin.matches.form', [
            'match' => new StadiumMatch([
                'home_color' => '#B91C1C',
                'away_color' => '#1D4ED8',
                'stadium_name' => 'Stadion Utama Gelora Bung Karno',
                'city' => 'Jakarta',
                'status' => 'upcoming',
                'kickoff_at' => now()->addDays(7)->setTime(19, 30),
            ]),
            'sectors' => $sectors,
            'pricesBySectorId' => $sectors->pluck('default_price', 'id')->all(),
            'isEdit' => false,
        ]);
    }

    /** Menyimpan jadwal pertandingan baru beserta harga seluruh sektor ke database. */
    public function store(SaveMatchRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $sectors = StadiumSector::query()->orderBy('code')->get();

        $match = DB::transaction(function () use ($validated, $sectors): StadiumMatch {
            $isFeatured = (bool) ($validated['is_featured'] ?? false);
            if ($isFeatured) {
                StadiumMatch::query()->update(['is_featured' => false]);
            }

            $kickoffAt = Carbon::parse($validated['kickoff_at']);
            $slug = $this->generateUniqueSlug($validated['home_team'], $validated['away_team']);

            $match = StadiumMatch::query()->create([
                'slug' => $slug,
                'home_team' => $validated['home_team'],
                'away_team' => $validated['away_team'],
                'home_short' => strtoupper($validated['home_short']),
                'home_color' => strtoupper($validated['home_color']),
                'away_short' => strtoupper($validated['away_short']),
                'away_color' => strtoupper($validated['away_color']),
                'competition' => $validated['competition'],
                'stadium_name' => $validated['stadium_name'],
                'city' => $validated['city'],
                'kickoff_at' => $kickoffAt,
                'kickoff_label' => $this->resolveKickoffLabel($validated['kickoff_label'] ?? null, $kickoffAt),
                'status' => $validated['status'],
                'is_featured' => $isFeatured,
            ]);

            foreach ($sectors as $sector) {
                $price = (int) ($validated['sector_prices'][$sector->id] ?? $sector->default_price);

                MatchSectorPrice::query()->create([
                    'match_id' => $match->id,
                    'sector_id' => $sector->id,
                    'price' => $price,
                ]);
            }

            return $match;
        });

        return redirect()
            ->route('admin.matches.index')
            ->with('status', "Jadwal {$match->home_team} vs {$match->away_team} berhasil ditambahkan.");
    }

    /** Menampilkan formulir ubah jadwal pertandingan dan harga per sektor. */
    public function edit(StadiumMatch $pertandingan): View
    {
        $pertandingan->load('sectorPrices');
        $sectors = StadiumSector::query()->orderBy('code')->get();
        $existingPrices = $pertandingan->sectorPrices->pluck('price', 'sector_id')->all();

        $pricesBySectorId = [];
        foreach ($sectors as $sector) {
            $pricesBySectorId[$sector->id] = $existingPrices[$sector->id] ?? $sector->default_price;
        }

        return view('admin.matches.form', [
            'match' => $pertandingan,
            'sectors' => $sectors,
            'pricesBySectorId' => $pricesBySectorId,
            'isEdit' => true,
        ]);
    }

    /** Memperbarui jadwal pertandingan dan harga sektor tanpa mengubah snapshot harga tiket yang sudah terjual. */
    public function update(SaveMatchRequest $request, StadiumMatch $pertandingan): RedirectResponse
    {
        $validated = $request->validated();
        $sectors = StadiumSector::query()->orderBy('code')->get();

        DB::transaction(function () use ($validated, $sectors, $pertandingan): void {
            $isFeatured = (bool) ($validated['is_featured'] ?? false);
            if ($isFeatured) {
                StadiumMatch::query()
                    ->where('id', '!=', $pertandingan->id)
                    ->update(['is_featured' => false]);
            }

            $kickoffAt = Carbon::parse($validated['kickoff_at']);

            $pertandingan->update([
                'home_team' => $validated['home_team'],
                'away_team' => $validated['away_team'],
                'home_short' => strtoupper($validated['home_short']),
                'home_color' => strtoupper($validated['home_color']),
                'away_short' => strtoupper($validated['away_short']),
                'away_color' => strtoupper($validated['away_color']),
                'competition' => $validated['competition'],
                'stadium_name' => $validated['stadium_name'],
                'city' => $validated['city'],
                'kickoff_at' => $kickoffAt,
                'kickoff_label' => $this->resolveKickoffLabel($validated['kickoff_label'] ?? null, $kickoffAt),
                'status' => $validated['status'],
                'is_featured' => $isFeatured,
            ]);

            foreach ($sectors as $sector) {
                if (! array_key_exists($sector->id, $validated['sector_prices'])) {
                    continue;
                }

                MatchSectorPrice::query()->updateOrCreate(
                    [
                        'match_id' => $pertandingan->id,
                        'sector_id' => $sector->id,
                    ],
                    [
                        'price' => (int) $validated['sector_prices'][$sector->id],
                    ],
                );
            }
        });

        return redirect()
            ->route('admin.matches.index')
            ->with('status', "Perubahan jadwal {$pertandingan->home_team} vs {$pertandingan->away_team} tersimpan.");
    }

    /** Menghapus jadwal pertandingan bila belum memiliki riwayat pemesanan; bila sudah ada, tolak dengan pesan jelas. */
    public function destroy(StadiumMatch $pertandingan): RedirectResponse
    {
        if ($pertandingan->bookings()->exists()) {
            return redirect()
                ->route('admin.matches.index')
                ->withErrors([
                    'delete' => "Pertandingan {$pertandingan->home_team} vs {$pertandingan->away_team} sudah memiliki pemesanan tiket sehingga tidak dapat dihapus. Ubah statusnya menjadi Dibatalkan jika laga batal.",
                ]);
        }

        $title = "{$pertandingan->home_team} vs {$pertandingan->away_team}";
        $pertandingan->delete();

        return redirect()
            ->route('admin.matches.index')
            ->with('status', "Jadwal pertandingan {$title} berhasil dihapus.");
    }

    /** Membuat slug dari nama kedua tim dan menambah angka (-2, -3, ...) bila slug itu sudah dipakai laga lain. */
    private function generateUniqueSlug(string $homeTeam, string $awayTeam): string
    {
        $base = Str::slug("{$homeTeam} vs {$awayTeam}");
        $slug = $base !== '' ? $base : 'pertandingan-baru';
        $counter = 2;

        while (StadiumMatch::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /** Memakai label jadwal yang diketik admin, atau menyusun label singkat (hari, tanggal, jam) dari waktu kickoff bila kosong. */
    private function resolveKickoffLabel(?string $inputLabel, Carbon $kickoffAt): string
    {
        $trimmed = trim((string) $inputLabel);
        if ($trimmed !== '') {
            return $trimmed;
        }

        $days = [
            0 => 'Min',
            1 => 'Sen',
            2 => 'Sel',
            3 => 'Rab',
            4 => 'Kam',
            5 => 'Jum',
            6 => 'Sab',
        ];
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        return sprintf(
            '%s, %d %s %d · %s WIB',
            $days[$kickoffAt->dayOfWeek] ?? 'Jadwal',
            $kickoffAt->day,
            $months[$kickoffAt->month] ?? $kickoffAt->format('M'),
            $kickoffAt->year,
            $kickoffAt->format('H:i'),
        );
    }
}
