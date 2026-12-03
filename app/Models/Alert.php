<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alert extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'notice_id',
        'offset_days',
        'channel',
        'remind_on',
        'status',
        'detail',
    ];

    protected function casts(): array
    {
        return [
            'offset_days' => 'integer',
            'remind_on' => 'date',
        ];
    }

    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }
}
