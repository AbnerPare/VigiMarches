<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Regulation extends Model
{
    protected $fillable = [
        'company_id', 'title', 'source', 'published_on', 'summary', 'obligations', 'body', 'status', 'validated_at',
    ];

    protected function casts(): array
    {
        return ['published_on' => 'date', 'validated_at' => 'datetime'];
    }
}
