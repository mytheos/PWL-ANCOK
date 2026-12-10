<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\StadiumMatch;
use App\Models\User;
use App\Support\StadiumCatalogData;
use Database\Seeders\StadiumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_view_auth_pages_and_are_redirected_from_protected_routes(): void
    {
        $this->get(route('ticketing.index'))->assertOk();
        $this->get(route('login'))->assertOk()->assertSee('Masuk ke ArenaTiket');
        $this->get(route('register'))->assertOk()->assertSee('Buat akun ArenaTiket');

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('gate.index'))->assertRedirect(route('login'));
        $this->get(route('bookings.index'))->assertRedirect(route('login'));
        $this->get(route('bookings.show', ['bookingCode' => 'TKT-DEMO01']))->assertRedirect(route('login'));

        $this->postJson(route('bookings.store'), [])->assertUnauthorized();
    }

    public function test_registration_creates_supporter_account_and_ignores_elevated_role_input(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Raka Suporter',
            'email' => 'raka@contoh.id',
            'phone' => '081234567899',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('ticketing.index'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'raka@contoh.id')->firstOrFail();
        $this->assertSame('supporter', $user->role);
        $this->assertSame('081234567899', $user->phone);
    }

    public function test_registration_validates_minimum_password_length_and_unique_email(): void
    {
        User::factory()->create(['email' => 'sudahada@contoh.id']);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Raka',
                'email' => 'sudahada@contoh.id',
                'phone' => '081234567899',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_login_redirects_each_role_to_its_home_and_rejects_bad_password(): void
    {
        $this->seed(StadiumSeeder::class);

        $this->from(route('login'))
            ->post(route('login.attempt'), [
                'email' => 'suporter@arenatiket.id',
                'password' => 'salah-banget',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email']);

        $this->assertGuest();

        $this->post(route('login.attempt'), [
            'email' => 'admin@arenatiket.id',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('login'))->assertRedirect(route('admin.dashboard'));
        $this->post(route('logout'))->assertRedirect(route('ticketing.index'));
        $this->assertGuest();

        $this->post(route('login.attempt'), [
            'email' => 'gate@arenatiket.id',
            'password' => 'password',
        ])->assertRedirect(route('gate.index'));

        $this->post(route('logout'))->assertRedirect(route('ticketing.index'));

        $this->post(route('login.attempt'), [
            'email' => 'suporter@arenatiket.id',
            'password' => 'password',
        ])->assertRedirect(route('ticketing.index'));
    }

    public function test_role_middleware_returns_forbidden_for_unauthorized_roles(): void
    {
        $this->seed(StadiumSeeder::class);

        $supporter = User::query()->where('email', 'suporter@arenatiket.id')->firstOrFail();
        $gateOfficer = User::query()->where('email', 'gate@arenatiket.id')->firstOrFail();
        $admin = User::query()->where('email', 'admin@arenatiket.id')->firstOrFail();

        $this->actingAs($supporter);
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('gate.index'))->assertForbidden();
        $this->get(route('bookings.index'))->assertOk();

        $this->actingAs($gateOfficer);
        $this->get(route('gate.index'))->assertOk();
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('bookings.index'))->assertForbidden();
        $this->postJson(route('bookings.store'), [])->assertForbidden();

        $this->actingAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('gate.index'))->assertForbidden();
        $this->get(route('bookings.index'))->assertForbidden();
        $this->postJson(route('bookings.store'), [])->assertForbidden();
    }

    public function test_admin_navigation_keeps_admin_on_management_pages(): void
    {
        $this->seed(StadiumSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $this->get(route('ticketing.index'))->assertRedirect(route('admin.dashboard'));
        $match = StadiumMatch::query()->where('slug', 'persija-vs-persib')->firstOrFail();
        $adminPages = [
            route('admin.dashboard') => 'Dasbor Pengelola Stadion',
            route('admin.matches.index') => 'Kelola Jadwal & Harga Sektor',
            route('admin.bookings.index') => 'Daftar Seluruh Pemesanan',
            route('admin.matches.create') => 'Tambah Pertandingan',
            route('admin.matches.edit', $match) => 'Ubah Jadwal & Harga Sektor',
        ];

        foreach ($adminPages as $url => $heading) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="container at-admin-container py-4 py-md-5"', false)
                ->assertSee('<h1 class="h4 mb-1">'.e($heading).'</h1>', false)
                ->assertSee('Kelola Jadwal & Harga')
                ->assertSee('Daftar Pemesanan')
                ->assertSee('aria-current=', false)
                ->assertDontSee('Pesan kursi ini');
        }

        $this->get(route('admin.matches.index'))
            ->assertSee('Tambah Pertandingan')
            ->assertSee('Edit & Harga')
            ->assertSee(route('ticketing.stadium', ['pertandingan' => 'persija-vs-persib']));
    }

    public function test_admin_can_preview_a_match_without_access_to_booking_controls(): void
    {
        $this->seed(StadiumSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $match = StadiumMatch::query()->where('slug', 'persija-vs-persib')->firstOrFail();
        $match->update(['status' => 'cancelled']);
        $booking = $match->bookings()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('ticketing.stadium', ['pertandingan' => $match->slug]))
            ->assertOk()
            ->assertViewHas('state.activeMatch.slug', $match->slug)
            ->assertViewHas('state.occupiedSeats', ['05-19-14' => true])
            ->assertSee('data-sold-seat="05-19-14"', false)
            ->assertSee('Sektor 05 · Baris 19 · Kursi 14')
            ->assertSee('Pratinjau stadion')
            ->assertSee('Pandangan 3D dari kursi terpilih')
            ->assertSee('Peta sektor')
            ->assertDontSee('Pesan kursi ini')
            ->assertDontSee('Subtotal')
            ->assertDontSee('id="ticket-qty-label"', false)
            ->assertDontSee('id="checkout-dialog"', false)
            ->assertDontSee('data-booking-url');

        $booking->update(['status' => 'pending', 'expires_at' => now()->subMinute()]);

        $this->get(route('ticketing.stadium', ['pertandingan' => $match->slug]))
            ->assertOk()
            ->assertViewHas('state.occupiedSeats', [])
            ->assertDontSee('data-sold-seat=', false)
            ->assertDontSee('Sektor 05 · Baris 19 · Kursi 14');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'pending']);
        $this->postJson(route('bookings.store'), [])->assertForbidden();
    }

    public function test_supporter_can_only_view_own_bookings_and_tickets(): void
    {
        $this->seed(StadiumSeeder::class);

        $owner = User::query()->where('email', 'suporter@arenatiket.id')->firstOrFail();
        $ownerBooking = Booking::query()->where('user_id', $owner->id)->firstOrFail();
        $otherSupporter = User::factory()->create([
            'email' => 'penonton2@arenatiket.id',
            'role' => 'supporter',
        ]);

        $this->actingAs($owner)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee($ownerBooking->booking_code);

        $this->actingAs($owner)
            ->get(route('bookings.show', ['bookingCode' => $ownerBooking->booking_code]))
            ->assertOk()
            ->assertSee($ownerBooking->booking_code);

        $this->actingAs($otherSupporter)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertDontSee($ownerBooking->booking_code);

        $this->actingAs($otherSupporter)
            ->get(route('bookings.show', ['bookingCode' => $ownerBooking->booking_code]))
            ->assertForbidden();
    }

    public function test_authenticated_supporter_booking_persists_with_user_id_in_database(): void
    {
        $this->seed(StadiumSeeder::class);

        $supporter = User::query()->where('email', 'suporter@arenatiket.id')->firstOrFail();
        $match = StadiumMatch::query()->where('slug', 'persija-vs-persib')->firstOrFail();
        $occupied = collect(StadiumCatalogData::initialOccupiedSeats($match->id))
            ->map(static fn (array $seat): string => "{$seat['sector_code']}-{$seat['row_number']}-{$seat['seat_number']}")
            ->flip();

        $freeSeat = 1;
        while ($occupied->has("05-19-{$freeSeat}") || $freeSeat === 14) {
            $freeSeat++;
        }

        $response = $this->actingAs($supporter)->postJson(route('bookings.store'), [
            'match_slug' => 'persija-vs-persib',
            'sector_code' => '05',
            'row_number' => 19,
            'seat_number' => $freeSeat,
            'ticket_count' => 1,
            'buyer_name' => $supporter->name,
            'buyer_email' => $supporter->email,
            'buyer_phone' => $supporter->phone,
            'payment_method' => 'Transfer Bank Virtual',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('booking.user_id', $supporter->id);

        $bookingCode = $response->json('booking.booking_code');

        $this->assertDatabaseHas('bookings', [
            'booking_code' => $bookingCode,
            'user_id' => $supporter->id,
        ]);
    }
}
