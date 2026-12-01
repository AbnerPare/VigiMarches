<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContractEvent extends Model
{
    protected $fillable = [
        'company_id', 'outcome_id', 'title', 'kind', 'due_on', 'amount', 'note', 'done_on',
    ];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'done_on' => 'date', 'amount' => 'integer'];
    }
}
