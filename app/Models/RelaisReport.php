<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RelaisReport extends Model
{
    public const RECEIVED = 'recu';

    public const VALIDATED = 'valide';

    public const DUPLICATE = 'doublon';

    public const REJECTED = 'rejete';

    protected $fillable = [
        'path', 'place', 'note', 'read_text', 'captured_at', 'status', 'duplicate_of', 'notice_id', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'captured_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function original(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of');
    }

    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }

    /**
     * Whether the report still waits for a decision.
     */
    public function isPending(): bool
    {
        return in_array($this->status, [self::RECEIVED, self::DUPLICATE], true) && $this->notice_id === null;
    }
}
