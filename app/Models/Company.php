<?php

namespace App\Models;

use App\Contracts\Embeddable;
use App\Services\Ai\Embedder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model implements Embeddable
{
    /** Fields of the company sheet, filled from the Companies screen. */
    public const IDENTITY = [
        'name', 'legal_name', 'legal_form', 'ifu', 'rccm', 'address', 'city', 'phone', 'email', 'website',
        'representative_name', 'representative_title', 'bank_name', 'bank_account',
    ];

    /**
     * Records that belong to a company. A company holding any of them is not deleted:
     * the cascade would erase its decisions, responses and vault.
     *
     * @var list<class-string<Model>>
     */
    private const OWNED = [
        User::class, Qualification::class, Decision::class, BidResponse::class, Registration::class,
        WorkTask::class, Alert::class, VaultItem::class, Review::class, Outcome::class,
        ContractEvent::class, Appeal::class, Regulation::class,
    ];

    protected $fillable = [
        'name',
        'legal_name',
        'legal_form',
        'ifu',
        'rccm',
        'address',
        'city',
        'phone',
        'email',
        'website',
        'representative_name',
        'representative_title',
        'bank_name',
        'bank_account',
        'slug',
        'schema_name',
        'logo_path',
        'profile',
    ];

    protected function casts(): array
    {
        return [
            'profile' => 'array',
        ];
    }

    /**
     * The company created from the configuration stays: every other screen falls back on it.
     */
    public function isDefault(): bool
    {
        return $this->slug === config('vigimarches.companies.0.slug');
    }

    public function holdsRecords(): bool
    {
        foreach (self::OWNED as $model) {
            $query = method_exists($model, 'acrossCompanies') ? $model::acrossCompanies() : $model::query();

            if ($query->where('company_id', $this->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    public function logoUrl(): ?string
    {
        return filled($this->logo_path) ? route('companies.logo', ['company' => $this->id, 'v' => substr(md5((string) $this->logo_path), 0, 8)]) : null;
    }

    /**
     * Up to two letters shown in place of a missing logo.
     */
    public function initials(): string
    {
        $words = preg_split('/[\s\-]+/u', trim((string) $this->name)) ?: [];
        $letters = array_map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)), array_filter($words));

        return implode('', array_slice($letters, 0, 2)) ?: '?';
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(Qualification::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(Decision::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(BidResponse::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(WorkTask::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function vaultItems(): HasMany
    {
        return $this->hasMany(VaultItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * The trade described by the profile, compared with notices to find close ones.
     */
    public function embeddingText(): string
    {
        $profile = is_array($this->profile) ? $this->profile : [];

        return Embedder::compose([
            Embedder::labelled('Domaines', Embedder::joined($profile['domains'] ?? [])),
            Embedder::labelled('Mots-clés', Embedder::joined($profile['keywords'] ?? [])),
            Embedder::labelled('Agréments', Embedder::joined($profile['approvals'] ?? [])),
        ]);
    }

    public function embeddingCompanyId(): ?int
    {
        return (int) $this->id;
    }
}
