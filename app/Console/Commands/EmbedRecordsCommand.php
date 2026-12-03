<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Ai\Embedder;
use App\Services\Search\SemanticIndex;
use App\Support\EmbeddingCatalog;
use Illuminate\Console\Command;

class EmbedRecordsCommand extends Command
{
    protected $signature = 'vigimarches:embeddings
        {--type=* : notice, regulation, outcome, response ou company ; tous par défaut}
        {--all : Recalcule aussi les enregistrements déjà à jour}
        {--limit=0 : Nombre maximal d’enregistrements traités par type, 0 pour tous}';

    protected $description = 'Calcule les vecteurs des avis, textes, résultats, réponses et profils nouveaux ou modifiés';

    public function handle(Embedder $embedder, SemanticIndex $index): int
    {
        $requested = array_values(array_filter((array) $this->option('type'), 'is_string'));
        $unknown = array_diff($requested, EmbeddingCatalog::all());

        if ($unknown !== []) {
            $this->error('Type inconnu : '.implode(', ', $unknown).'. Types possibles : '.implode(', ', EmbeddingCatalog::all()).'.');

            return self::INVALID;
        }

        $reason = $embedder->disabledReason();

        if ($reason !== null) {
            $this->warn('Embeddings désactivés. '.$reason);

            return self::SUCCESS;
        }

        $types = $requested === [] ? EmbeddingCatalog::all() : $requested;
        $limit = max(0, (int) $this->option('limit'));
        $failed = 0;

        foreach ($types as $type) {
            if (! EmbeddingCatalog::isEnabled($type)) {
                $removed = $index->forget($type);
                $this->line($type.' : ignoré, données de l’entreprise (INFOMANIAK_AI_EMBEDDING_PRIVATE=false)'.($removed > 0 ? ', '.$removed.' vecteur(s) retiré(s)' : '').'.');

                continue;
            }

            $result = $index->sync($type, (bool) $this->option('all'), $limit);
            $failed += $result['failed'];
            $this->info($type.' : '.$result['done'].' vectorisé(s), '.$result['removed'].' retiré(s)'.($result['failed'] > 0 ? ', '.$result['failed'].' en échec' : '').'.');
        }

        if ($failed > 0) {
            $this->warn($failed.' enregistrement(s) en échec, voir le journal.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
