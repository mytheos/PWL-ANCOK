<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CheckinLog;
use App\Models\User;
use Database\Seeders\StadiumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCheckinHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_open_checkin_history(): void
    {
        $this->seed(StadiumSeeder::class);

        $this->get(route('admin.checkins.index'))->assertRedirect(route('login'));

        foreach (['supporter', 'gate_officer'] as $role) {
            $this->actingAs(User::query()->where('role', $role)->firstOrFail())
                ->get(route('admin.checkins.index'))
                ->assertForbidden();
        }

        $this->actingAs(User::query()->where('role', 'admin')->firstOrFail())
            ->get(route('admin.checkins.index'))
            ->assertOk()
            ->assertSee('Riwayat Check-in Gerbang');
    }

    public function test_history_lists_gate_scans_and_filters_by_status_and_code(): void
    {
        $this->seed(StadiumSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $officer = User::query()->where('role', 'gate_officer')->firstOrFail();
        $booking = Booking::query()->where('status', 'paid')->firstOrFail();
        $paidCode = $booking->booking_code;
        $matchSelection = ['match_id' => $booking->match_id];

        $this->actingAs($officer)->post(route('gate.verify'), $matchSelection + ['booking_code' => $paidCode]);
        $this->post(route('gate.verify'), $matchSelection + ['booking_code' => $paidCode]);
        $this->post(route('gate.verify'), $matchSelection + ['booking_code' => 'TKT-NOPE99']);

        $this->assertSame(3, CheckinLog::query()->count());

        $this->actingAs($admin)
            ->get(route('admin.checkins.index'))
            ->assertOk()
            ->assertSee($paidCode)
            ->assertSee('TKT-NOPE99')
            ->assertSee($officer->name);

        $this->actingAs($admin)
            ->get(route('admin.checkins.index', ['status' => 'already_used']))
            ->assertOk()
            ->assertSee($paidCode)
            ->assertDontSee('TKT-NOPE99');

        $this->actingAs($admin)
            ->get(route('admin.checkins.index', ['q' => 'NOPE99']))
            ->assertOk()
            ->assertSee('TKT-NOPE99')
            ->assertDontSee($paidCode);

        // Nilai status di luar daftar jatuh ke "semua" dan tidak membuat galat.
        $this->actingAs($admin)
            ->get(route('admin.checkins.index', ['status' => 'sembarang']))
            ->assertOk()
            ->assertSee('TKT-NOPE99');
    }
}
