<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StadiumSector extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'tribune',
        'gate_code',
        'tier_label',
        'row_start',
        'row_end',
        'total_rows',
        'seats_per_row',
        'default_price',
        'angle_start',
        'angle_end',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'seats_per_row' => 'integer',
            'default_price' => 'integer',
            'angle_start' => 'float',
            'angle_end' => 'float',
        ];
    }

    /**
     * @return HasMany<MatchSectorPrice, $this>
     */
    public function matchPrices(): HasMany
    {
        return $this->hasMany(MatchSectorPrice::class, 'sector_id');
    }

    /**
     * @return HasMany<BookedSeat, $this>
     */
    public function bookedSeats(): HasMany
    {
        return $this->hasMany(BookedSeat::class, 'sector_id');
    }
}
