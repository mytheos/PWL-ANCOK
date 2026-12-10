<?php

namespace App\Models;

use Database\Factories\StadiumMatchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StadiumMatch extends Model
{
    /** @use HasFactory<StadiumMatchFactory> */
    use HasFactory;

    protected $table = 'matches';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'home_team',
        'away_team',
        'home_logo',
        'away_logo',
        'home_short',
        'home_color',
        'away_short',
        'away_color',
        'competition',
        'stadium_name',
        'city',
        'kickoff_label',
        'kickoff_at',
        'status',
        'is_featured',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kickoff_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    /**
     * @return HasMany<MatchSectorPrice, $this>
     */
    public function sectorPrices(): HasMany
    {
        return $this->hasMany(MatchSectorPrice::class, 'match_id');
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'match_id');
    }

    /**
     * @return HasMany<BookedSeat, $this>
     */
    public function bookedSeats(): HasMany
    {
        return $this->hasMany(BookedSeat::class, 'match_id');
    }

    /**
     * @return HasMany<BookedSeat, $this>
     */
    public function activeBookedSeats(): HasMany
    {
        return $this->hasMany(BookedSeat::class, 'match_id')->where('is_active', 1);
    }
}
