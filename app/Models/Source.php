<?php

namespace App\Models;

use App\Enums\SourceCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Source extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'url',
        'collector',
        'official',
        'active',
        'last_collected_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'category' => SourceCategory::class,
            'official' => 'boolean',
            'active' => 'boolean',
            'last_collected_at' => 'datetime',
        ];
    }

    public function editions(): HasMany
    {
        return $this->hasMany(Edition::class);
    }

    public function sightings(): HasMany
    {
        return $this->hasMany(NoticeSighting::class);
    }
}
