<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appeal extends Model
{
    protected $fillable = [
        'company_id', 'outcome_id', 'title', 'article', 'proof', 'source', 'document_path', 'status',
    ];
}
