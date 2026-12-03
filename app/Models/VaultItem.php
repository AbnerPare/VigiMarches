<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VaultItem extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'kind', 'label', 'detail', 'amount', 'expires_on', 'file_path',
    ];

    protected function casts(): array
    {
        return ['expires_on' => 'date', 'amount' => 'integer'];
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(VaultReminder::class);
    }
}
