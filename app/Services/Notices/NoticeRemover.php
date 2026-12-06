<?php

declare(strict_types=1);

namespace App\Services\Notices;

use App\Models\BidResponse;
use App\Models\Decision;
use App\Models\Embedding;
use App\Models\Notice;
use App\Models\Outcome;
use App\Models\Qualification;
use App\Models\Registration;
use App\Models\RelaisReport;
use App\Models\SubscriberAlert;
use App\Models\WorkTask;
use App\Services\Relais\RelaisPublisher;
use App\Support\EmbeddingCatalog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Deletes a notice entered by mistake.
 *
 * Collected notices are the archive the terms of reference ask to keep (history, competitors, opportunities),
 * so only a notice that came from a field relay, with no follow-up in any company, may go.
 */
final class NoticeRemover
{
    /**
     * Reasons that keep the notice, empty when it may be deleted.
     *
     * @return list<string>
     */
    public function blockers(Notice $notice): array
    {
        $reasons = [];

        if (! $this->enteredByHand($notice)) {
            $reasons[] = __('L’avis vient de la collecte : il reste dans l’historique. Écartez-le dans Qualification s’il ne sert pas.');
        }

        $followUps = [
            [Decision::acrossCompanies(), __('une décision')],
            [BidResponse::acrossCompanies(), __('une réponse')],
            [Registration::acrossCompanies(), __('une inscription')],
            [WorkTask::acrossCompanies(), __('des tâches')],
            [Outcome::acrossCompanies(), __('un résultat')],
            [SubscriberAlert::query(), __('une alerte aux abonnés')],
            [Qualification::acrossCompanies()->whereNotNull('validated_at'), __('une qualification validée')],
        ];

        $found = [];
        foreach ($followUps as [$query, $label]) {
            if ($query->where('notice_id', $notice->id)->exists()) {
                $found[] = $label;
            }
        }

        if ($found !== []) {
            $reasons[] = __('L’avis a déjà une suite : :items.', ['items' => implode(', ', $found)]);
        }

        return $reasons;
    }

    public function canDelete(Notice $notice): bool
    {
        return $this->blockers($notice) === [];
    }

    /**
     * Ids, among the given notices, that may be deleted. Two queries per page instead of one check per row.
     *
     * @param  Collection<int, Notice>  $notices  notices with their sightings and sources loaded
     * @return list<int>
     */
    public function deletableIds(Collection $notices): array
    {
        $candidates = $notices->filter(fn (Notice $notice): bool => $this->enteredByHand($notice))->modelKeys();

        if ($candidates === []) {
            return [];
        }

        $kept = collect([
            Decision::acrossCompanies(),
            BidResponse::acrossCompanies(),
            Registration::acrossCompanies(),
            WorkTask::acrossCompanies(),
            Outcome::acrossCompanies(),
            SubscriberAlert::query(),
            Qualification::acrossCompanies()->whereNotNull('validated_at'),
        ])->flatMap(fn ($query) => $query->whereIn('notice_id', $candidates)->distinct()->pluck('notice_id'))
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->all();

        return array_values(array_diff($candidates, $kept));
    }

    /**
     * Deletes the notice and what was derived from it; the relais photos return to the queue.
     *
     * @return int number of relais photos put back to review
     */
    public function delete(Notice $notice): int
    {
        $reasons = $this->blockers($notice);

        if ($reasons !== []) {
            throw new RuntimeException(implode(' ', $reasons));
        }

        return DB::transaction(function () use ($notice): int {
            $returned = RelaisReport::query()
                ->where('notice_id', $notice->id)
                ->update(['status' => RelaisReport::RECEIVED, 'notice_id' => null, 'reviewed_at' => null]);

            Embedding::query()->withoutGlobalScopes()
                ->where('embeddable_type', EmbeddingCatalog::NOTICE)
                ->where('embeddable_id', $notice->id)
                ->delete();

            $notice->delete();

            return $returned;
        });
    }

    /**
     * True when no collected publication carries the notice: every sighting is a field relay photo.
     */
    private function enteredByHand(Notice $notice): bool
    {
        $notice->loadMissing('sightings.source');

        return $notice->sightings->every(
            fn ($sighting): bool => $sighting->source?->code === RelaisPublisher::SOURCE_CODE,
        );
    }
}
