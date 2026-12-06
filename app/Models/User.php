<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Access;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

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
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_last_step',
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
            'group_id' => 'integer',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
            'phone_verified_at' => 'datetime',
        ];
    }

    /**
     * Whether a second factor is confirmed for this account.
     */
    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    /**
     * Whether a login code may be sent by SMS: a verified phone number is required.
     */
    public function canReceiveSmsCodes(): bool
    {
        return filled($this->phone) && $this->phone_verified_at !== null;
    }

    /**
     * Slug of the user's group: the group alone decides the permissions.
     */
    public function roleSlug(): ?string
    {
        if ($this->relationLoaded('group') && $this->getRelation('group')?->getKey() !== $this->group_id) {
            $this->unsetRelation('group');
        }

        return $this->group?->slug;
    }

    public function roleLabel(): string
    {
        return (string) $this->group?->name;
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
