<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'company_id',
        'review_on',
        'status',
        'document_path',
        'notice_count',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'review_on' => 'date',
            'notice_count' => 'integer',
            'validated_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
