<?php

namespace App\Services\Suite;

use App\Models\Company;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

class DossierWriter
{
    /**
     * @param  list<string>  $gaps
     * @param  list<array{label: string, amount: ?int}>  $tariffs
     * @param  list<string>  $references
     * @param  list<string>  $cvs
     */
    public function response(Company $company, string $title, array $gaps, array $tariffs, array $references, array $cvs): string
    {
        $document = new PhpWord;
        $section = $document->addSection();
        $section->addText($company->name, ['bold' => true, 'size' => 16]);
        $section->addText('Réponse — '.$title);
        $section->addText('Madame, Monsieur,');
        $section->addText($company->name.' présente son dossier pour : '.$title.'.');

        $tax = trim((string) data_get($company->profile, 'tax_regime', ''));

        if ($tax === '' && $company->slug === 'filinfo') {
            $tax = 'TVA non applicable';
        }

        if ($tax !== '') {
            $section->addText(str_ends_with($tax, '.') ? $tax : $tax.'.');
        }

        $section->addText('Offre technique : à rédiger à partir du dossier. Aucune expérience n’est ajoutée.');
        $section->addText($references === [] ? 'Références enregistrées : aucune.' : 'Références enregistrées : '.implode(' ; ', $references));
        $section->addText($cvs === [] ? 'CV enregistrés : aucun.' : 'CV enregistrés : '.implode(' ; ', $cvs));
        $section->addText('Offre financière :');

        if ($tariffs === []) {
            $section->addText('Aucun prix enregistré dans la grille.', ['color' => 'C00000']);
        }

        foreach ($tariffs as $line) {
            $amount = $line['amount'] === null ? 'montant non écrit' : number_format($line['amount'], 0, ',', ' ').' FCFA';
            $section->addText($line['label'].' : '.$amount);
        }

        $section->addText('Éléments manquants :');

        if ($gaps === []) {
            $section->addText('Aucun manque relevé dans le coffre.');
        }

        foreach ($gaps as $gap) {
            $section->addText($gap, ['color' => 'C00000']);
        }

        return $this->save($document, 'reponses/'.$company->slug.'-'.now()->format('YmdHis').'.docx');
    }

    /**
     * @param  list<string>  $domains
     */
    public function registration(Company $company, string $structure, array $domains): string
    {
        $document = new PhpWord;
        $section = $document->addSection();
        $section->addText('Demande d’inscription', ['bold' => true, 'size' => 16]);
        $section->addText($company->name.' demande son inscription auprès de '.$structure.'.');
        $section->addText($domains === [] ? 'Domaines : non écrits dans l’avis.' : 'Domaines écrits dans l’avis et dans le profil : '.implode(' ; ', $domains));
        $section->addText('Les pièces jointes sont celles présentes dans le coffre. Aucune pièce n’est inventée.');

        return $this->save($document, 'inscriptions/'.$company->slug.'-'.now()->format('YmdHis').'.docx');
    }

    public function appeal(Company $company, string $title, ?string $article, ?string $proof, ?string $source): string
    {
        $document = new PhpWord;
        $section = $document->addSection();
        $section->addText('Projet de recours — document interne', ['bold' => true, 'size' => 16]);
        $section->addText($title);
        $section->addText('Texte ou article : '.($article ?: 'non écrit'));
        $section->addText('Preuve : '.($proof ?: 'non écrite'));
        $section->addText('Source : '.($source ?: 'non écrite'));
        $section->addText('Ce projet est soumis à la direction et à un conseil juridique avant tout dépôt. Il n’est pas déposé par le logiciel.');

        return $this->save($document, 'recours/'.$company->slug.'-'.now()->format('YmdHis').'.docx');
    }

    /**
     * Management report of a period, built from SteeringStatistics.
     *
     * @param  array{period: string, window: array{label: string}, funnel: list<array<string, mixed>>, success: array<string, mixed>, decisions: list<array<string, mixed>>, trend: array<string, mixed>, pending: array<string, mixed>, today: CarbonImmutable}  $report
     */
    public function steering(Company $company, array $report): string
    {
        $document = new PhpWord;
        $document->setDefaultFontName('Calibri');
        $document->setDefaultFontSize(10);
        $document->addTableStyle('figures', ['borderSize' => 4, 'borderColor' => 'D1D5DB', 'cellMargin' => 70], ['bgColor' => 'F3F4F6']);
        $heading = ['bold' => true, 'size' => 13, 'color' => '143028'];
        $muted = ['color' => '6B7280', 'size' => 9];
        $bold = ['bold' => true];
        $right = ['alignment' => Jc::END];
        $number = static fn (int $value): string => number_format($value, 0, ',', ' ');
        $section = $document->addSection(['marginLeft' => 1000, 'marginRight' => 1000, 'marginTop' => 900, 'marginBottom' => 900]);

        $section->addText('Pilotage — '.$company->name, ['bold' => true, 'size' => 18, 'color' => '143028']);
        $section->addText('Période : '.$report['period'].' ('.$report['window']['label'].'). Rapport préparé le '.$report['today']->locale('fr')->isoFormat('D MMMM YYYY').'.', $muted);
        $section->addText('Chaque chiffre est compté sur les données enregistrées dans VigiMarchés ; un taux sans base reste vide.', $muted);

        $section->addTextBreak();
        $section->addText('Entonnoir commercial', $heading);
        $table = $section->addTable('figures');
        $table->addRow();
        foreach (['Étape', 'Nombre', 'Part de l’étape précédente', 'Période précédente'] as $label) {
            $table->addCell(2400)->addText($label, $bold);
        }
        foreach ($report['funnel'] as $stage) {
            $table->addRow();
            $table->addCell(2400)->addText($stage['label']);
            $table->addCell(2400)->addText($number($stage['count']), null, $right);
            $table->addCell(2400)->addText($stage['rate'] === null ? '—' : $stage['rate'].' %', null, $right);
            $table->addCell(2400)->addText($stage['previous'] === null ? '—' : $number($stage['previous']), null, $right);
        }

        $success = $report['success'];
        $section->addTextBreak();
        $section->addText('Résultats des réponses', $heading);
        $section->addText(sprintf(
            'Gagnés : %s · Rejetés : %s · Infructueux : %s · Taux de réussite : %s%s.',
            $number($success['won']),
            $number($success['lost']),
            $number($success['fruitless']),
            $success['rate'] === null ? 'non calculé' : $success['rate'].' %',
            $success['previousRate'] === null ? '' : ' (période précédente : '.$success['previousRate'].' %)',
        ));
        $this->rows($section, 'Motifs de rejet écrits', $success['motives'], 'Aucun motif écrit.', $bold);
        $this->rows($section, 'Décisions prises', $report['decisions'], 'Aucune décision sur la période.', $bold);

        $section->addTextBreak();
        $section->addText('Évolution sur douze mois', $heading);
        $table = $section->addTable('figures');
        $table->addRow();
        $table->addCell(2400)->addText('Mois', $bold);
        foreach ($report['trend']['series'] as $label) {
            $table->addCell(2400)->addText($label, $bold);
        }
        foreach ($report['trend']['months'] as $month) {
            $table->addRow();
            $table->addCell(2400)->addText($month['label']);
            foreach (array_keys($report['trend']['series']) as $key) {
                $table->addCell(2400)->addText($number($month['values'][$key]), null, $right);
            }
        }

        $pending = $report['pending'];
        $section->addTextBreak();
        $section->addText('À traiter au '.$report['today']->locale('fr')->isoFormat('D MMMM YYYY'), $heading);
        foreach ([
            'Tâches en retard' => $pending['lateTasks'],
            'Réponses à valider' => $pending['toValidate'],
            'Avis retenus à remettre sous 7 jours' => $pending['deadlineCount'],
            'Pièces du coffre expirées' => $pending['vaultExpired'],
            'Pièces du coffre qui expirent sous 30 jours' => $pending['vaultSoon'],
        ] as $label => $value) {
            $section->addListItem($label.' : '.$number($value));
        }
        foreach ($pending['deadlines'] as $deadline) {
            $section->addListItem($deadline['deadline'].' — '.$deadline['object'], 1);
        }

        return $this->save($document, 'pilotage/'.$company->slug.'-'.now()->format('YmdHis').'.docx');
    }

    /**
     * @param  list<array{label: string, count: int, share: int}>  $rows
     * @param  array<string, mixed>  $bold
     */
    private function rows(Section $section, string $title, array $rows, string $empty, array $bold): void
    {
        $section->addText($title, $bold);

        if ($rows === []) {
            $section->addText($empty);

            return;
        }

        foreach ($rows as $row) {
            $section->addListItem($row['label'].' : '.number_format($row['count'], 0, ',', ' ').' ('.$row['share'].' %)');
        }
    }

    private function save(PhpWord $document, string $path): string
    {
        Storage::disk('local')->makeDirectory(dirname($path));
        IOFactory::createWriter($document, 'Word2007')->save(Storage::disk('local')->path($path));

        return $path;
    }
}
