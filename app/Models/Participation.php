<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Participation extends Model
{
    protected $fillable = [
        'competitor_id', 'authority', 'object', 'lot', 'forecast_amount', 'read_amount',
        'corrected_amount', 'rank', 'won', 'motive', 'grouping', 'source_note',
    ];

    protected function casts(): array
    {
        return ['won' => 'boolean', 'rank' => 'integer'];
    }

    public function competitor(): BelongsTo
    {
        return $this->belongsTo(Competitor::class);
    }
}
