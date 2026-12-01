<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Edition extends Model
{
    protected $fillable = [
        'source_id',
        'external_key',
        'number',
        'title',
        'published_on',
        'retrieved_at',
        'document_url',
        'text_status',
        'text_note',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'published_on' => 'date',
            'retrieved_at' => 'datetime',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }
}
