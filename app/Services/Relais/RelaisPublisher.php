<?php

declare(strict_types=1);

namespace App\Services\Relais;

use App\Enums\SourceCategory;
use App\Models\Notice;
use App\Models\NoticeSighting;
use App\Models\RelaisReport;
use App\Models\Source;
use App\Services\Collection\CollectedNotice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Turns a field photo into a notice: the notice list then shows "Relais terrain" among its sources.
 */
class RelaisPublisher
{
    public const SOURCE_CODE = 'relais';

    /**
     * The source every relais notice is attached to. It is never collected automatically.
     */
    public function source(): Source
    {
        $source = Source::query()->firstOrNew(['code' => self::SOURCE_CODE]);

        if (! $source->exists) {
            $source->fill([
                'name' => 'Relais terrain',
                'category' => SourceCategory::Entreprise,
                'url' => rtrim((string) config('app.url'), '/').'/relais',
                'collector' => self::SOURCE_CODE,
                'official' => false,
                'active' => false,
            ])->save();
        }

        return $source;
    }

    /**
     * Creates the notice (or joins the existing one with the same reference) and marks the report validated.
     *
     * @param  array{object: string, kind?: string|null, authority?: string|null, reference?: string|null, deadline_on?: string|null}  $fields
     */
    public function publish(RelaisReport $report, array $fields): Notice
    {
        if (! $report->isPending()) {
            throw new InvalidArgumentException(__('Ce relais est déjà traité.'));
        }

        $incoming = new CollectedNotice(
            object: trim($fields['object']),
            url: self::sightingUrl($report),
            kind: $fields['kind'] ?? 'avis',
            reference: filled($fields['reference'] ?? null) ? trim((string) $fields['reference']) : null,
            authority: filled($fields['authority'] ?? null) ? trim((string) $fields['authority']) : null,
            publishedOn: ($report->captured_at ?? $report->created_at)?->toDateString(),
            deadlineOn: $fields['deadline_on'] ?? null,
        );

        return DB::transaction(function () use ($report, $incoming): Notice {
            $notice = Notice::query()->firstOrNew(['fingerprint' => $incoming->fingerprint()]);

            if (! $notice->exists) {
                $notice->fill([
                    'kind' => $incoming->kind,
                    'reference' => $incoming->reference,
                    'authority' => $incoming->authority,
                    'object' => $incoming->object,
                    'published_on' => $incoming->publishedOn,
                    'deadline_on' => $incoming->deadlineOn,
                ]);
            } else {
                foreach (['reference', 'authority', 'deadline_on'] as $field) {
                    $value = match ($field) {
                        'reference' => $incoming->reference,
                        'authority' => $incoming->authority,
                        'deadline_on' => $incoming->deadlineOn,
                    };

                    if (blank($notice->{$field}) && filled($value)) {
                        $notice->{$field} = $value;
                    }
                }
            }

            $notice->save();

            NoticeSighting::query()->updateOrCreate(
                ['notice_id' => $notice->id, 'source_id' => $this->source()->id, 'url' => $incoming->url],
                ['retrieved_at' => Carbon::now()],
            );

            $report->forceFill([
                'status' => RelaisReport::VALIDATED,
                'notice_id' => $notice->id,
                'reviewed_at' => Carbon::now(),
            ])->save();

            return $notice;
        });
    }

    /**
     * Relative link stored on the sighting, so it does not depend on the host that served the request.
     */
    public static function sightingUrl(RelaisReport $report): string
    {
        return '/relais/suivi?relais='.$report->id;
    }

    public function reject(RelaisReport $report): void
    {
        if (! $report->isPending()) {
            throw new InvalidArgumentException(__('Ce relais est déjà traité.'));
        }

        $report->forceFill(['status' => RelaisReport::REJECTED, 'reviewed_at' => Carbon::now()])->save();
    }

    /**
     * Deletes the report, its photo and the sighting it added. The notice stays if another source saw it.
     */
    public function delete(RelaisReport $report): void
    {
        DB::transaction(function () use ($report): void {
            if ($report->notice_id !== null) {
                NoticeSighting::query()
                    ->where('notice_id', $report->notice_id)
                    ->where('source_id', $this->source()->id)
                    ->where('url', self::sightingUrl($report))
                    ->delete();
            }

            RelaisReport::query()->where('duplicate_of', $report->id)->update(['duplicate_of' => null]);
            $report->delete();
        });

        Storage::disk('local')->delete([$report->path, $report->path.'.json']);
    }
}
