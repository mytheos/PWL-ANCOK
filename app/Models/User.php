<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'user_id');
    }

    /**
     * @return HasMany<CheckinLog, $this>
     */
    public function checkinLogs(): HasMany
    {
        return $this->hasMany(CheckinLog::class, 'officer_id');
    }

    /** Benar bila pengguna berperan admin (kelola laga, harga, dan riwayat). */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Benar bila pengguna berperan petugas gerbang (validasi tiket di pintu masuk). */
    public function isGateOfficer(): bool
    {
        return $this->role === 'gate_officer';
    }

    /** Benar bila pengguna berperan suporter (memesan dan membayar tiket). */
    public function isSupporter(): bool
    {
        return $this->role === 'supporter';
    }
}
