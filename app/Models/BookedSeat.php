<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookedSeat extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'booking_id',
        'match_id',
        'sector_id',
        'row_label',
        'seat_number',
        'price',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'seat_number' => 'integer',
            'price' => 'integer',
            'is_active' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    /**
     * @return BelongsTo<StadiumMatch, $this>
     */
    public function match(): BelongsTo
    {
        return $this->belongsTo(StadiumMatch::class, 'match_id');
    }

    /**
     * @return BelongsTo<StadiumSector, $this>
     */
    public function sector(): BelongsTo
    {
        return $this->belongsTo(StadiumSector::class, 'sector_id');
    }
}
