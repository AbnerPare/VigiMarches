<?php

namespace App\Models;

use App\Contracts\Embeddable;
use App\Services\Ai\Embedder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Notice extends Model implements Embeddable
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

    public function subscriberAlerts(): HasMany
    {
        return $this->hasMany(SubscriberAlert::class);
    }

    public function outcomes(): HasMany
    {
        return $this->hasMany(Outcome::class);
    }

    /**
     * Only the public fields of the notice.
     */
    public function embeddingText(): string
    {
        $requirements = Embedder::joined($this->requirements);

        return Embedder::compose([
            $this->object,
            Embedder::labelled('Autorité contractante', $this->authority),
            Embedder::labelled('Procédure', $this->procedure_type),
            Embedder::labelled('Référence', $this->reference),
            Embedder::labelled('Exigences', $requirements),
        ]);
    }

    public function embeddingCompanyId(): ?int
    {
        return null;
    }
}
