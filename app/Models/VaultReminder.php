<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VaultReminder extends Model
{
    protected $fillable = ['vault_item_id', 'remind_on', 'status'];

    protected function casts(): array
    {
        return ['remind_on' => 'date'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(VaultItem::class, 'vault_item_id');
    }
}
