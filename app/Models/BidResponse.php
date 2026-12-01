<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BidResponse extends Model
{
    protected $table = 'responses';

    protected $fillable = [
        'company_id', 'notice_id', 'title', 'source_text', 'document_path', 'gaps', 'status', 'validated_at',
    ];

    protected function casts(): array
    {
        return ['gaps' => 'array', 'validated_at' => 'datetime'];
    }

    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }
}
