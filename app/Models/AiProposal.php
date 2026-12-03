<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What a language model suggests for a notice. Nothing is written elsewhere until a person accepts it.
 *
 * @property int $company_id
 * @property int|null $ai_call_id
 * @property int $notice_id
 * @property string $task
 * @property string $verdict
 * @property int|null $confidence
 * @property string $motive
 * @property string $quote
 * @property string $status
 */
class AiProposal extends Model
{
    use BelongsToCompany;

    public const PENDING = 'en_attente';

    public const ACCEPTED = 'acceptee';

    public const REJECTED = 'rejetee';

    public const KEEP = 'retenir';

    public const DROP = 'ecarter';

    protected $fillable = [
        'company_id', 'ai_call_id', 'notice_id', 'task', 'verdict', 'confidence', 'motive', 'quote',
        'status', 'decided_by', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'notice_id' => 'integer',
            'confidence' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }

    public function call(): BelongsTo
    {
        return $this->belongsTo(AiCall::class, 'ai_call_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * Qualification status written when the proposal is accepted.
     */
    public function qualificationStatus(): string
    {
        return $this->verdict === self::KEEP ? 'retenu' : 'ecarte';
    }
}
