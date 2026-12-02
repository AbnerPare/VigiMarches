<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserGroup extends Model
{
    protected $fillable = ['name', 'slug', 'protected'];

    protected function casts(): array
    {
        return ['protected' => 'boolean'];
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(GroupPermission::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'group_id');
    }
}
