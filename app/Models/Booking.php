<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'booking_code',
        'user_id',
        'match_id',
        'total_amount',
        'status',
        'payment_method',
        'expires_at',
        'paid_at',
        'checked_in_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'checked_in_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<StadiumMatch, $this>
     */
    public function match(): BelongsTo
    {
        return $this->belongsTo(StadiumMatch::class, 'match_id');
    }

    /**
     * @return HasMany<BookedSeat, $this>
     */
    public function seats(): HasMany
    {
        return $this->hasMany(BookedSeat::class, 'booking_id')->orderBy('seat_number');
    }

    /**
     * @return HasMany<CheckinLog, $this>
     */
    public function checkinLogs(): HasMany
    {
        return $this->hasMany(CheckinLog::class, 'booking_id');
    }
}
