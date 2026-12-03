<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\Ai\NoticePrequalifier;
use Illuminate\Console\Command;

/**
 * Prepares the AI proposals of every company. Nothing is decided: a person accepts or rejects each one.
 */
class PrequalifyNoticesCommand extends Command
{
    protected $signature = 'vigimarches:ia-qualifier {--limite= : Avis envoyés au plus par entreprise}';

    protected $description = 'Propose un verdict motivé pour les avis ouverts, à valider dans l’atelier IA.';

    public function handle(NoticePrequalifier $prequalifier): int
    {
        $limit = $this->option('limite');

        foreach (Company::query()->orderBy('id')->get() as $company) {
            $result = $prequalifier->run($company, is_numeric($limit) ? (int) $limit : null);
            $this->line($company->name.' : '.__('intelligence.run_result', ['proposed' => $result['proposed'], 'dropped' => $result['dropped']])
                .($result['stopped'] !== null ? ' '.$result['stopped'] : ''));
        }

        return self::SUCCESS;
    }
}
