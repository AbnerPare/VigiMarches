<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractEvent extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'outcome_id', 'title', 'kind', 'due_on', 'amount', 'note', 'done_on',
    ];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'done_on' => 'date', 'amount' => 'integer'];
    }

    public function outcome(): BelongsTo
    {
        return $this->belongsTo(Outcome::class);
    }
}
