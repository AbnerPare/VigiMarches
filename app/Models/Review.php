<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use BelongsToCompany;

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
}
