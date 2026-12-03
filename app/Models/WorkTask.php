<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkTask extends Model
{
    use BelongsToCompany;

    protected $fillable = ['company_id', 'notice_id', 'label', 'due_on', 'status'];

    protected function casts(): array
    {
        return ['due_on' => 'date'];
    }

    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }
}
