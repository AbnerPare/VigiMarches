<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Notice;
use App\Services\Ai\Embedder;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Pgvector\Laravel\Vector;
use Throwable;

class EmbedNoticesCommand extends Command
{
    protected $signature = 'vigimarches:embeddings
        {--all : Recalcule aussi les avis déjà à jour}
        {--limit=0 : Nombre maximal d’avis traités, 0 pour tous}';

    protected $description = 'Calcule les vecteurs des avis nouveaux ou modifiés pour la recherche par sens';

    public function handle(Embedder $embedder): int
    {
        $reason = $embedder->disabledReason();

        if ($reason !== null) {
            $this->warn('Embeddings désactivés. '.$reason);

            return self::SUCCESS;
        }

        $model = (string) $embedder->model();
        $batch = max(1, (int) config('vigimarches.ai.embedding_batch', 32));
        $limit = max(0, (int) $this->option('limit'));
        $done = 0;
        $failed = 0;

        $query = Notice::query()
            ->select(['id', 'object', 'authority', 'procedure_type', 'reference', 'requirements'])
            ->orderBy('id');

        if (! $this->option('all')) {
            $query->where(fn (Builder $pending) => $pending
                ->whereNull('embedded_at')
                ->orWhereColumn('updated_at', '>', 'embedded_at')
                ->orWhere('embedding_model', '!=', $model)
                ->orWhereNull('embedding_model'));
        }

        if ($limit > 0) {
            $query->limit($limit);
        }

        $query->chunkById($batch, function (Collection $notices) use ($embedder, $model, &$done, &$failed): void {
            $notices = $notices->filter(fn (Notice $notice): bool => Embedder::text($notice) !== '')->values();

            if ($notices->isEmpty()) {
                return;
            }

            try {
                $vectors = $embedder->embed($notices->map(fn (Notice $notice): string => Embedder::text($notice))->all());
            } catch (Throwable $exception) {
                $failed += $notices->count();
                Log::warning('Embeddings des avis non calculés.', [
                    'ids' => $notices->modelKeys(),
                    'message' => $exception->getMessage(),
                ]);

                return;
            }

            foreach ($notices as $position => $notice) {
                // Query builder update: keeps updated_at as is, so the notice is not seen as modified again.
                Notice::query()->whereKey($notice->id)->toBase()->update([
                    'embedding' => new Vector($vectors[$position]),
                    'embedding_model' => $model,
                    'embedded_at' => now(),
                ]);
                $done++;
            }
        });

        $this->info($done.' avis vectorisé(s).');

        if ($failed > 0) {
            $this->warn($failed.' avis en échec, voir le journal.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
