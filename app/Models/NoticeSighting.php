<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NoticeSighting extends Model
{
    protected $fillable = [
        'notice_id',
        'source_id',
        'edition_id',
        'url',
        'discrepancy',
        'retrieved_at',
    ];

    protected function casts(): array
    {
        return [
            'retrieved_at' => 'datetime',
        ];
    }

    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function edition(): BelongsTo
    {
        return $this->belongsTo(Edition::class);
    }
}
