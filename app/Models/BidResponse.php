<?php

namespace App\Models;

use App\Contracts\Embeddable;
use App\Models\Concerns\BelongsToCompany;
use App\Services\Ai\Embedder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BidResponse extends Model implements Embeddable
{
    use BelongsToCompany;

    protected $table = 'responses';

    protected $fillable = [
        'company_id', 'notice_id', 'title', 'source_text', 'document_path', 'gaps', 'status', 'validated_at',
    ];

    protected function casts(): array
    {
        return ['gaps' => 'array', 'validated_at' => 'datetime'];
    }

    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }

    /**
     * The title and the notice text the response answers; the uploaded document stays on the server.
     */
    public function embeddingText(): string
    {
        return Embedder::compose([$this->title, $this->source_text]);
    }

    public function embeddingCompanyId(): ?int
    {
        return $this->company_id === null ? null : (int) $this->company_id;
    }
}
