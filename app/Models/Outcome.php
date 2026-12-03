<?php

namespace App\Models;

use App\Contracts\Embeddable;
use App\Models\Concerns\BelongsToCompany;
use App\Services\Ai\Embedder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Outcome extends Model implements Embeddable
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'notice_id', 'authority', 'object', 'result', 'rank', 'motive',
        'published_on', 'appeal_on', 'winner_name', 'source_text',
    ];

    protected function casts(): array
    {
        return ['published_on' => 'date', 'appeal_on' => 'date', 'rank' => 'integer'];
    }

    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ContractEvent::class);
    }

    public function appeals(): HasMany
    {
        return $this->hasMany(Appeal::class);
    }

    /**
     * What the market was about and who got it: the published result, not the company's prices.
     */
    public function embeddingText(): string
    {
        return Embedder::compose([
            $this->object,
            Embedder::labelled('Autorité contractante', $this->authority),
            Embedder::labelled('Attributaire', $this->winner_name),
            Embedder::labelled('Motif', $this->motive),
        ]);
    }

    public function embeddingCompanyId(): ?int
    {
        return $this->company_id === null ? null : (int) $this->company_id;
    }
}
