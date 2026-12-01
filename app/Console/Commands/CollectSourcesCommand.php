<?php

namespace App\Console\Commands;

use App\Services\Collection\CollectionRunner;
use Illuminate\Console\Command;

class CollectSourcesCommand extends Command
{
    protected $signature = 'vigimarches:collect {--source= : Code d’une seule source}';

    protected $description = 'Récupère les avis sur les sources publiques enregistrées';

    public function handle(CollectionRunner $runner): int
    {
        $code = $this->option('source');
        $report = $runner->run(is_string($code) && $code !== '' ? $code : null);

        $this->info($report->editions.' édition(s), '.$report->notices.' avis, '.$report->succeeded.' source(s) lue(s), '.$report->failed.' en échec.');

        return $report->failed > 0 && $report->succeeded === 0 ? self::FAILURE : self::SUCCESS;
    }
}
