<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RelaisReport extends Model
{
    protected $fillable = [
        'path', 'place', 'note', 'read_text', 'captured_at', 'status', 'duplicate_of',
    ];

    protected function casts(): array
    {
        return ['captured_at' => 'datetime'];
    }
}
