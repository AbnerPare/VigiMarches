<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pgvector\Laravel\HasNeighbors;
use Pgvector\Laravel\Vector;

class Notice extends Model
{
    use HasNeighbors;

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

    protected $hidden = ['embedding'];

    protected function casts(): array
    {
        return [
            'quotidien_number' => 'integer',
            'published_on' => 'date',
            'deadline_on' => 'date',
            'requirements' => 'array',
            'details' => 'array',
            'embedding' => Vector::class,
            'embedded_at' => 'datetime',
        ];
    }

    public function sightings(): HasMany
    {
        return $this->hasMany(NoticeSighting::class);
    }
}
