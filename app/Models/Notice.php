<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Notice extends Model
{
    protected $fillable = [
        'fingerprint',
        'kind',
        'reference',
        'authority',
        'object',
        'procedure_type',
        'quotidien_number',
        'published_on',
        'deadline_on',
        'requirements',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'quotidien_number' => 'integer',
            'published_on' => 'date',
            'deadline_on' => 'date',
            'requirements' => 'array',
            'details' => 'array',
        ];
    }

    public function sightings(): HasMany
    {
        return $this->hasMany(NoticeSighting::class);
    }
}
