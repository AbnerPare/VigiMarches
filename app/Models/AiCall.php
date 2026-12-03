<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * One request sent to a language model, with the tokens and the cost it really used.
 *
 * @property int $company_id
 * @property string $task
 * @property string $lane
 * @property string $model
 * @property int $input_tokens
 * @property int $output_tokens
 * @property int $cost_millionths
 * @property string $outcome
 * @property string|null $error
 */
class AiCall extends Model
{
    use BelongsToCompany;

    public const SUCCEEDED = 'reussi';

    public const FAILED = 'echoue';

    protected $fillable = [
        'company_id', 'task', 'lane', 'model', 'input_tokens', 'output_tokens', 'cost_millionths', 'outcome', 'error',
    ];

    protected function casts(): array
    {
        return [
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'cost_millionths' => 'integer',
        ];
    }
}
