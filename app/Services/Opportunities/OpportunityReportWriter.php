<?php

declare(strict_types=1);

namespace App\Services\Opportunities;

use App\Models\Company;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

class OpportunityReportWriter
{
    public function __construct(private OpportunityReader $reader) {}

    public function write(Company $company): string
    {
        $report = $this->reader->report($company);
        $path = 'opportunites/'.$company->slug.'-rapport.docx';
        Storage::disk('local')->makeDirectory('opportunites');
        $document = new PhpWord;
        $document->addTitleStyle(1, ['bold' => true, 'size' => 16]);
        $section = $document->addSection();
        $section->addTitle('Rapport trimestriel des opportunités', 1);
        $section->addText($company->name);
        $section->addText('Période : '.$report['period']);
        $section->addText('Aucun chiffre n’est estimé. Un nombre absent reste non calculé.');
        $section->addText('Marchés observés : '.$report['markets_label']);
        $section->addText('Candidats en moyenne : '.$report['average_label']);
        $section->addText('Part infructueuse : '.$report['fruitless_label']);
        $section->addText('Part à candidat unique : '.$report['single_label']);
        $section->addText('Part relancée : '.$report['relaunched_label']);
        $section->addText($report['concentration']);
        $this->block($section, 'Marchés à faible concurrence', $report['thin'], $report['empty_thin']);
        $this->block($section, 'Avis ouverts', $report['open'], $report['empty_open']);
        $this->block($section, 'Marchés à venir', $report['upcoming'], $report['empty_upcoming']);
        $this->block($section, 'Axes de développement', $report['axes'], $report['empty_axes']);
        $this->block($section, 'Retards de paiement', $report['constraints'], $report['empty_constraints']);
        $this->buckets($section, 'Par acheteur', $report['buyers'], $report['empty_indicators']);
        $this->buckets($section, 'Par domaine', $report['domains'], $report['empty_indicators']);
        $this->buckets($section, 'Par territoire', $report['regions'], $report['empty_indicators']);
        IOFactory::createWriter($document, 'Word2007')->save(Storage::disk('local')->path($path));

        return $path;
    }

    /**
     * @param  list<array{title: string, basis: string}>  $items
     */
    private function block($section, string $heading, array $items, string $empty): void
    {
        $section->addTextBreak();
        $section->addText($heading, ['bold' => true]);

        if ($items === []) {
            $section->addText($empty);

            return;
        }

        foreach ($items as $item) {
            $section->addText($item['title'].' — '.$item['basis']);
        }
    }

    /**
     * @param  list<array{label: string, markets: string, candidates: string, fruitless: string, single: string, relaunched: string, amount: string}>  $rows
     */
    private function buckets($section, string $heading, array $rows, string $empty): void
    {
        $section->addTextBreak();
        $section->addText($heading, ['bold' => true]);

        if ($rows === []) {
            $section->addText($empty);

            return;
        }

        foreach ($rows as $row) {
            $count = (int) $row['markets'];
            $word = $count > 1 ? 'marchés' : 'marché';
            $section->addText($row['label'].' : '.$count.' '.$word.', candidats '.$row['candidates'].', infructueux '.$row['fruitless'].', candidat unique '.$row['single'].', relancés '.$row['relaunched'].', montant '.$row['amount'].'.');
        }
    }
}
