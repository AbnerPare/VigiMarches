<?php

namespace App\Console\Commands;

use App\Models\Notice;
use App\Services\Collection\CollectionRunner;
use Illuminate\Console\Command;

class CollectSourcesCommand extends Command
{
    protected $signature = 'vigimarches:collect {--source= : Code d’une seule source} {--if-empty : Ne collecte que si aucun avis n’est encore enregistré}';

    protected $description = 'Récupère les avis sur les sources publiques enregistrées';

    public function handle(CollectionRunner $runner): int
    {
        if ($this->option('if-empty') && Notice::query()->exists()) {
            $this->comment('Des avis sont déjà enregistrés.');

            return self::SUCCESS;
        }

        $code = $this->option('source');
        $report = $runner->run(is_string($code) && $code !== '' ? $code : null);

        $this->info($report->editions.' édition(s), '.$report->notices.' avis, '.$report->succeeded.' source(s) lue(s), '.$report->failed.' en échec.');

        return $report->failed > 0 && $report->succeeded === 0 ? self::FAILURE : self::SUCCESS;
    }
}
