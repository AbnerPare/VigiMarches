<?php

namespace App\Services\Collection;

use App\Models\Edition;
use App\Models\Notice;
use App\Models\NoticeSighting;
use App\Models\Source;
use Illuminate\Support\Carbon;

class NoticeStore
{
    /**
     * @return array{editions: int, notices: int}
     */
    public function save(Source $source, CollectionResult $result): array
    {
        $retrievedAt = Carbon::now();

        foreach ($result->editions as $edition) {
            $values = [
                'number' => $edition->number,
                'title' => $edition->title,
                'published_on' => $edition->publishedOn,
                'retrieved_at' => $retrievedAt,
                'document_url' => $edition->documentUrl,
            ];

            if ($edition->textStatus !== null) {
                $values['text_status'] = $edition->textStatus;
                $values['text_note'] = $edition->textNote;
            }

            Edition::query()->updateOrCreate(
                ['source_id' => $source->id, 'external_key' => $edition->key],
                $values,
            );
        }

        $stored = 0;

        foreach ($result->notices as $incoming) {
            $notice = Notice::query()->firstOrNew(['fingerprint' => $incoming->fingerprint()]);
            $creating = ! $notice->exists;
            $discrepancy = null;

            if ($creating) {
                $notice->fill($this->attributes($incoming));
            } else {
                $discrepancy = $this->fillExisting($notice, $incoming, $source);
            }

            $notice->save();

            NoticeSighting::query()->updateOrCreate(
                [
                    'notice_id' => $notice->id,
                    'source_id' => $source->id,
                    'url' => $incoming->url,
                ],
                [
                    'edition_id' => $this->editionId($incoming->quotidienNumber),
                    'discrepancy' => $discrepancy,
                    'retrieved_at' => $retrievedAt,
                ],
            );

            $stored++;
        }

        return ['editions' => count($result->editions), 'notices' => $stored];
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(CollectedNotice $incoming): array
    {
        $attributes = [
            'kind' => $incoming->kind,
            'reference' => $incoming->reference,
            'authority' => $incoming->authority,
            'object' => $incoming->object,
            'procedure_type' => $incoming->procedureType,
            'quotidien_number' => $incoming->quotidienNumber,
            'published_on' => $incoming->publishedOn,
            'deadline_on' => $incoming->deadlineOn,
        ];

        if ($incoming->requirementsRead) {
            $attributes['requirements'] = $incoming->requirements;
        }

        if ($incoming->detailsRead) {
            $attributes['details'] = $incoming->details;
        }

        return $attributes;
    }

    private function fillExisting(Notice $notice, CollectedNotice $incoming, Source $source): ?string
    {
        foreach (['reference', 'authority', 'procedure_type', 'quotidien_number', 'published_on', 'deadline_on'] as $field) {
            $value = match ($field) {
                'reference' => $incoming->reference,
                'authority' => $incoming->authority,
                'procedure_type' => $incoming->procedureType,
                'quotidien_number' => $incoming->quotidienNumber,
                'published_on' => $incoming->publishedOn,
                'deadline_on' => $incoming->deadlineOn,
            };

            if (blank($notice->{$field}) && filled($value)) {
                $notice->{$field} = $value;
            }
        }

        if ($incoming->requirementsRead && ($source->official || $notice->requirements === null)) {
            $notice->requirements = $incoming->requirements;
        }

        if ($incoming->detailsRead && ($source->official || $notice->details === null)) {
            $notice->details = $incoming->details;
        }

        $previous = (string) $notice->object;

        if ($source->official && $incoming->object !== '') {
            $notice->object = $incoming->object;
            $notice->kind = $incoming->kind;

            if ($previous !== '' && $previous !== $incoming->object) {
                NoticeSighting::query()
                    ->where('notice_id', $notice->id)
                    ->where('source_id', '!=', $source->id)
                    ->update(['discrepancy' => 'Le texte de cette source diffère de la fiche retenue.']);
            }

            return null;
        }

        if ($notice->object !== '' && $incoming->object !== '' && $notice->object !== $incoming->object) {
            return 'Le texte de cette source diffère de la fiche retenue.';
        }

        return null;
    }

    private function editionId(?int $number): ?int
    {
        if ($number === null) {
            return null;
        }

        return Edition::query()
            ->where('number', $number)
            ->whereHas('source', fn ($query) => $query->where('official', true))
            ->value('id');
    }
}
