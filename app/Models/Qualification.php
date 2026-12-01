<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Qualification extends Model
{
    protected $fillable = [
        'company_id',
        'notice_id',
        'score',
        'justification',
        'opportunity',
        'status',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'opportunity' => 'integer',
            'validated_at' => 'datetime',
        ];
    }

    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
