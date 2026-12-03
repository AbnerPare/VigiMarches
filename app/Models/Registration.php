<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Registration extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'notice_id', 'structure', 'domains', 'deposited_on', 'valid_until', 'receipt', 'document_path', 'status',
    ];

    protected function casts(): array
    {
        return ['domains' => 'array', 'deposited_on' => 'date', 'valid_until' => 'date'];
    }

    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }
}
