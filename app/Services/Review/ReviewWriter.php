<?php

namespace App\Services\Review;

use App\Models\Company;
use App\Models\Qualification;
use App\Models\Review;
use App\Services\Opportunities\OpportunityReader;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

class ReviewWriter
{
    public function __construct(private OpportunityReader $opportunities) {}

    public function write(Company $company, Carbon $day): Review
    {
        $date = $day->toDateString();
        $review = Review::query()->firstOrNew([
            'company_id' => $company->id,
            'review_on' => $date,
        ]);

        if ($review->status === 'validee') {
            return $review;
        }

        $qualifications = Qualification::query()
            ->where('company_id', $company->id)
            ->where('status', '!=', 'ecarte')
            ->where(function ($query) {
                $query->where('status', 'retenu')->orWhere('score', '>', 0);
            })
            ->with('notice')
            ->get()
            ->sortByDesc(fn (Qualification $qualification) => $qualification->score ?? -1)
            ->values();

        $path = 'revues/'.$company->slug.'-'.$date.'.docx';
        Storage::disk('local')->makeDirectory('revues');
        $document = new PhpWord;
        $document->addTitleStyle(1, ['bold' => true, 'size' => 16]);
        $section = $document->addSection();
        $section->addTitle('Revue du jour', 1);
        $section->addText($day->locale('fr')->isoFormat('dddd D MMMM YYYY'));
        $section->addText('Entreprise : '.$company->name);
        $section->addText('Les avis ci-dessous ont un mot du profil écrit dans le texte, ou ont été retenus. Un responsable valide avant toute diffusion.');

        if ($qualifications->isEmpty()) {
            $section->addText('Aucun avis du profil n’est écrit dans les avis recueillis.');
        }

        foreach ($qualifications as $qualification) {
            $notice = $qualification->notice;
            $section->addTextBreak();
            $section->addText($notice->object, ['bold' => true]);
            $section->addText('Décision : '.$this->decision($qualification->status).($qualification->score === null ? '' : ' — note proposée '.$qualification->score));
            $section->addText($qualification->justification);
            $section->addText($qualification->opportunity === null
                ? 'Note d’opportunité : historique de concurrence indisponible.'
                : 'Note d’opportunité : '.$qualification->opportunity.'.');
            $section->addText('Autorité : '.($notice->authority ?: 'non écrit'));
            $section->addText('Référence : '.($notice->reference ?: 'non écrit'));
            $section->addText('Date limite : '.($notice->deadline_on?->format('d/m/Y') ?: 'non écrit'));
            $section->addText('Heure limite : '.($notice->details['deadline_time'] ?? 'non écrit'));
            $section->addText('Première action : '.$this->action($notice->requirements));
        }

        $section->addTextBreak();
        $section->addText('Suggestions de marchés peu concurrentiels', ['bold' => true]);
        $suggestions = $this->opportunities->report($company)['suggestions'];

        if ($suggestions === []) {
            $section->addText('Aucune suggestion : aucun marché peu concurrentiel n’écrit une ligne du profil.');
        }

        foreach ($suggestions as $suggestion) {
            $section->addText($suggestion['title'].' — '.$suggestion['basis']);
        }

        IOFactory::createWriter($document, 'Word2007')->save(Storage::disk('local')->path($path));

        $review->fill([
            'status' => 'proposee',
            'document_path' => $path,
            'notice_count' => $qualifications->count(),
        ]);
        $review->save();

        return $review;
    }

    private function decision(string $status): string
    {
        return match ($status) {
            'retenu' => 'retenu',
            'ecarte' => 'écarté',
            default => 'proposé',
        };
    }

    private function action(?array $requirements): string
    {
        foreach ($requirements ?? [] as $item) {
            if (($item['kind'] ?? null) === 'retirer' && filled($item['label'] ?? null)) {
                return 'Retirer le dossier — '.$item['label'];
            }
        }

        return 'non écrite dans l’avis';
    }
}
