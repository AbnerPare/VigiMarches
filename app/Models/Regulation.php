<?php

namespace App\Models;

use App\Contracts\Embeddable;
use App\Models\Concerns\BelongsToCompany;
use App\Services\Ai\Embedder;
use Illuminate\Database\Eloquent\Model;

class Regulation extends Model implements Embeddable
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'title', 'source', 'published_on', 'summary', 'obligations', 'body', 'status', 'validated_at',
    ];

    protected function casts(): array
    {
        return ['published_on' => 'date', 'validated_at' => 'datetime'];
    }

    public function embeddingText(): string
    {
        return Embedder::compose([
            $this->title,
            Embedder::labelled('Source', $this->source),
            Embedder::labelled('Résumé', $this->summary),
            Embedder::labelled('Obligations', $this->obligations),
            $this->body,
        ]);
    }

    public function embeddingCompanyId(): ?int
    {
        return $this->company_id === null ? null : (int) $this->company_id;
    }
}
