<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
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

    /**
     * The administrator group and the group given to public sign-ups stay in place.
     */
    public function isPermanent(): bool
    {
        return $this->protected || $this->slug === UserRole::Lecteur->value;
    }

    /**
     * Identifier of the group with this slug; the default groups are created by the migrations.
     */
    public static function idFor(UserRole|string $slug): int
    {
        return (int) static::query()
            ->where('slug', $slug instanceof UserRole ? $slug->value : $slug)
            ->valueOrFail('id');
    }
}
