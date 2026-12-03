<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appeal extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'outcome_id', 'title', 'article', 'proof', 'source', 'document_path', 'status',
    ];

    public function outcome(): BelongsTo
    {
        return $this->belongsTo(Outcome::class);
    }
}
