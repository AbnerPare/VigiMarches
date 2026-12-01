<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Buyer extends Model
{
    protected $fillable = [
        'name', 'contact_name', 'function_name', 'address', 'phone', 'email',
        'withdrawal_place', 'submission_place',
    ];

    public function contacts(): HasMany
    {
        return $this->hasMany(BuyerTouch::class);
    }
}
