<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Competitor extends Model
{
    protected $fillable = ['name'];

    public function participations(): HasMany
    {
        return $this->hasMany(Participation::class);
    }
}
