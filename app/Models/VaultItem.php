<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VaultItem extends Model
{
    protected $fillable = [
        'company_id', 'kind', 'label', 'detail', 'amount', 'expires_on', 'file_path',
    ];

    protected function casts(): array
    {
        return ['expires_on' => 'date', 'amount' => 'integer'];
    }
}
