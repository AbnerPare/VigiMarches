<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Outcome extends Model
{
    protected $fillable = [
        'company_id', 'notice_id', 'authority', 'object', 'result', 'rank', 'motive',
        'published_on', 'appeal_on', 'winner_name', 'source_text',
    ];

    protected function casts(): array
    {
        return ['published_on' => 'date', 'appeal_on' => 'date', 'rank' => 'integer'];
    }

    public function events(): HasMany
    {
        return $this->hasMany(ContractEvent::class);
    }
}
