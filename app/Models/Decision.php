<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Decision extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'notice_id', 'interest', 'capacity', 'pieces_note', 'partners', 'risks',
        'choice', 'motive', 'author_name', 'decided_at', 'blocked_reason',
    ];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }
}
