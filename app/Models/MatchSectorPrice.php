<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchSectorPrice extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'match_id',
        'sector_id',
        'price',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
        ];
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
