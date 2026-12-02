<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use App\Support\Access;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'group_id',
        'company_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function setRoleAttribute(UserRole|string|null $value): void
    {
        $this->attributes['role'] = $value instanceof UserRole ? $value->value : $value;
    }

    public function roleSlug(): ?string
    {
        $role = $this->role;

        if ($role instanceof UserRole) {
            return $role->value;
        }

        return $role === null || $role === '' ? null : (string) $role;
    }

    public function roleLabel(): string
    {
        $slug = $this->roleSlug();

        return $this->group?->name
            ?? UserRole::tryFrom((string) $slug)?->label()
            ?? (string) $slug;
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            $slug = $user->roleSlug();

            if ($slug === null || ! Schema::hasTable('user_groups')) {
                return;
            }

            $groupId = UserGroup::query()->where('slug', $slug)->value('id');

            if ($groupId !== null) {
                $user->group_id = $groupId;
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class, 'group_id');
    }

    public function allows(string $ability): bool
    {
        return Access::allows($this, $ability);
    }
}
