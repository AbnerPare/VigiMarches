<?php

namespace App\Services\Suite;

use App\Models\Company;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\PhpWord;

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

    public function steering(string $body): string
    {
        $path = 'pilotage/situation-'.now()->format('Ymd').'.txt';
        Storage::disk('local')->makeDirectory('pilotage');
        Storage::disk('local')->put($path, $body);

        return $path;
    }

    private function save(PhpWord $document, string $path): string
    {
        Storage::disk('local')->makeDirectory(dirname($path));
        \PhpOffice\PhpWord\IOFactory::createWriter($document, 'Word2007')->save(Storage::disk('local')->path($path));

        return $path;
    }
}
