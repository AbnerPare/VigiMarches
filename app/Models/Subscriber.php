<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscriber extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'domains', 'regions', 'status', 'validated_at'];

    protected function casts(): array
    {
        return ['domains' => 'array', 'regions' => 'array', 'validated_at' => 'datetime'];
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(SubscriberAlert::class);
    }
}
