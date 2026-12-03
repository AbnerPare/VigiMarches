<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Pgvector\Laravel\HasNeighbors;
use Pgvector\Laravel\Vector;

/**
 * The vector of one searchable record, computed from its text by the embedding model.
 *
 * @property string $embeddable_type
 * @property int $embeddable_id
 * @property int|null $company_id
 * @property Vector|null $embedding
 * @property string $model
 * @property string $content_hash
 */
class Embedding extends Model
{
    use HasNeighbors;

    protected $fillable = [
        'embeddable_type',
        'embeddable_id',
        'company_id',
        'embedding',
        'model',
        'content_hash',
        'embedded_at',
    ];

    protected $hidden = ['embedding'];

    protected function casts(): array
    {
        return [
            'embeddable_id' => 'integer',
            'company_id' => 'integer',
            'embedding' => Vector::class,
            'embedded_at' => 'datetime',
        ];
    }
}
