<?php

namespace Tests\Unit;

use App\Services\Collection\ArcopListingParser;
use App\Services\Collection\DgcmefListingParser;
use App\Services\Collection\FasoMarchesParser;
use App\Services\Collection\HtmlPageParser;
use App\Services\Collection\IssueGapFinder;
use App\Services\Collection\CollectedEdition;
use App\Services\Collection\NoticeDetailsParser;
use App\Services\Collection\PdfText;
use App\Services\Collection\QuotidienNoticeParser;
use App\Services\Collection\RequiredDocumentsParser;
use App\Services\Collection\SecopListingParser;
use App\Services\Collection\Text;
use PHPUnit\Framework\TestCase;

class CollectionParsersTest extends TestCase
{
    public function test_secop_listing_keeps_the_issue_number_and_the_official_pdf(): void
    {
        $editions = (new SecopListingParser)->editions([
            'content' => [[
                'id' => 28,
                'titre' => 'Quotidien n°4542 – Lundi 30 novembre 2026',
                'pdfs' => [['rang' => 1, 'nom' => 'Quotidien N°4542']],
                'datePublication' => '2026-11-29T17:58:34',
            ]],
        ]);

        $this->assertCount(1, $editions);
        $this->assertSame(4542, $editions[0]->number);
        $this->assertSame('2026-11-30', $editions[0]->publishedOn);
        $this->assertSame(
            'https://secop-gateway.finances.bf/api/revue/publications/quotidiens/28/pdfs/1?service=revue-ms',
            $editions[0]->documentUrl,
        );
    }

    public function test_dgcmef_listing_reads_pdf_links_only(): void
    {
        $html = <<<'HTML'
            <a href="/sites/default/files/2026-10/Quotidien%20N%C2%B04509.pdf">Quotidien n°4509 - Mercredi 14 octobre 2026</a>
            <a href="/fr/contact">Nous écrire</a>
        HTML;

        $editions = (new DgcmefListingParser)->editions($html, 'https://www.dgcmef.gov.bf/fr/revue-de-march-s-pour-tous');

        $this->assertCount(1, $editions);
        $this->assertSame(4509, $editions[0]->number);
        $this->assertSame('2026-10-14', $editions[0]->publishedOn);
        $this->assertStringContainsString('Quotidien%20N%C2%B04509.pdf', $editions[0]->documentUrl);
    }

    public function test_arcop_listing_reads_the_call_titles(): void
    {
        $html = '<h3 class="elementor-heading-title"><a href="https://arcop.bf/appels-doffres/plan-de-passation-des-marches-ppm-2026/">Plan de passation des marchés (PPM) 2026 de l&rsquo;ARCOP</a></h3>';

        $notices = (new ArcopListingParser)->notices($html, 'https://www.arcop.bf/appels-doffres/');

        $this->assertCount(1, $notices);
        $this->assertSame('Plan de passation des marchés (PPM) 2026 de l’ARCOP', $notices[0]->object);
        $this->assertSame('ARCOP', $notices[0]->authority);
        $this->assertNull($notices[0]->deadlineOn);
    }

    public function test_fasomarches_card_does_not_invent_a_missing_amount_or_deadline(): void
    {
        $html = <<<'HTML'
            <div class="marche-card">
              <span class="badge badge-orange">Demande de prix</span>
              <span class="badge badge-date"><i class="fas fa-calendar-day"></i> 30/11/2026</span>
              <div class="marche-card-title">Acquisition de matériel</div>
              <div class="marche-card-autorite"><i></i> COMMUNE DE OUAGADOUGOU</div>
              <i class="fas fa-hashtag"></i><span>N° 2026-01/CO/PRCP</span>
              <i class="fas fa-newspaper"></i><span>Quotidien n°4542 – Lundi 30 novembre 2026</span>
              <a href="/marches/1088/">Voir détail</a>
            </div>
        HTML;

        $notices = (new FasoMarchesParser)->notices($html, 'https://www.faso-marches.com.bf/marches/');

        $this->assertCount(1, $notices);
        $this->assertSame('N° 2026-01/CO/PRCP', $notices[0]->reference);
        $this->assertSame('COMMUNE DE OUAGADOUGOU', $notices[0]->authority);
        $this->assertSame(4542, $notices[0]->quotidienNumber);
        $this->assertSame('2026-11-30', $notices[0]->publishedOn);
        $this->assertNull($notices[0]->deadlineOn);
        $this->assertSame('https://www.faso-marches.com.bf/marches/1088/', $notices[0]->url);
    }

    public function test_a_public_page_keeps_only_links_that_look_like_notices(): void
    {
        $html = <<<'HTML'
            <a href="/contact">Contact</a>
            <a href="/avis-appel-offres-forage">Avis d'appel d'offres pour un forage</a>
            <a href="mailto:redaction@journal.test">Écrire</a>
        HTML;

        $notices = (new HtmlPageParser)->notices($html, 'https://journal.test/une');

        $this->assertCount(1, $notices);
        $this->assertSame('https://journal.test/avis-appel-offres-forage', $notices[0]->url);
    }

    public function test_missing_issue_numbers_are_the_holes_between_the_known_ones(): void
    {
        $this->assertSame([4541], (new IssueGapFinder)->missing([4540, 4542, 4542]));
        $this->assertSame([], (new IssueGapFinder)->missing([]));
    }

    public function test_the_written_submission_file_is_listed_and_a_usual_checklist_is_not(): void
    {
        $text = <<<'TEXT'
            devront produire, comme les autres, un dossier composé de :
            a) Une lettre de demande d'inscription adressée à la personne responsable
            b) Une présentation de l'entreprise indiquant son domaine d'activité
            c) Une copie de l'agrément pour les domaines qui l'exigent
            d) Une copie du Registre de commerce et de crédit mobilier
            e) Une copie de l'identifiant financier unique (IFU).
            NB : Aucun candidat ne peut soumissionner dans plus de trois domaines.
            Pièces habituellement demandées : attestation fiscale, CNSS, certificat de non faillite.
        TEXT;

        $items = (new RequiredDocumentsParser)->read($text);

        $this->assertSame([
            'Une lettre de demande d\'inscription adressée à la personne responsable',
            'Une présentation de l\'entreprise indiquant son domaine d\'activité',
            'Une copie de l\'agrément pour les domaines qui l\'exigent',
            'Une copie du Registre de commerce et de crédit mobilier',
            'Une copie de l\'identifiant financier unique (IFU)',
        ], array_column($items, 'label'));
        $this->assertNotContains('retirer', array_column($items, 'kind'));
    }

    public function test_a_price_request_keeps_the_guarantee_and_the_file_to_withdraw(): void
    {
        $text = <<<'TEXT'
            ouverte aux personnes physiques ou morales titulaire d'un agrément ou autorisation d'exercer dans le domaine du gardiennage délivré par le Ministère en charge de la sécurité pour autant qu'elles ne soient pas sous le coup d'interdiction.
            Tout candidat doit retirer un jeu complet du dossier de demande de prix au bureau indiqué, moyennant paiement d'un montant non remboursable de trente mille (30 000) FCFA pour le lot1 au service de recouvrement.
            Les offres présentées en un (01) original et deux (02) copies, et accompagnées d'une garantie de soumission sous la forme d'une déclaration de garantie devront parvenir avant la date limite.
        TEXT;

        $items = (new RequiredDocumentsParser)->read($text);
        $labels = array_column($items, 'label');

        $this->assertCount(4, $items);
        $this->assertSame('Offre en un (01) original et deux (02) copies', $labels[0]);
        $this->assertStringContainsString('Garantie de soumission sous la forme d\'une déclaration de garantie', $labels[1]);
        $this->assertStringContainsString('Agrément ou autorisation d\'exercer dans le domaine du gardiennage', $labels[2]);
        $this->assertStringNotContainsString('pour autant', $labels[2]);
        $this->assertSame('retirer', $items[3]['kind']);
        $this->assertStringContainsString('Dossier de demande de prix', $labels[3]);
        $this->assertStringContainsString('30 000', $labels[3]);
        $this->assertStringNotContainsString('RCCM', implode(' ', $labels));
    }

    public function test_a_notice_without_a_file_list_stays_empty(): void
    {
        $this->assertSame([], (new RequiredDocumentsParser)->read('Avis de report de la date limite au 12 décembre 2026.'));
    }

    public function test_written_fields_are_kept_and_absent_fields_stay_out(): void
    {
        $text = <<<'TEXT'
            AVIS D'APPEL D'OFFRES. Autorité contractante : Mairie de Ouagadougou.
            Lot 1 : production de spots.
            Le montant prévisionnel de la prestation est de quarante millions (40 000 000) FCFA.
            Le retrait du dossier se fait au secrétariat de la mairie.
            Le dépôt des offres se fait à la direction des marchés.
            Les plis parviennent au plus tard le 15 décembre 2026 à 10 heures.
            Quotidien des marchés publics, page 12.
            Conditions particulières : agrément de gardiennage exigé.
        TEXT;

        $details = (new NoticeDetailsParser)->read($text);

        $this->assertSame('2026-12-15', $details['deadline_on']);
        $this->assertSame('10 heures', $details['deadline_time']);
        $this->assertSame('quarante millions (40 000 000) FCFA', $details['estimated_amount']);
        $this->assertSame('secrétariat de la mairie', $details['withdrawal_place']);
        $this->assertSame('la direction des marchés', $details['submission_place']);
        $this->assertSame('12', $details['source_page']);
        $this->assertSame(['Lot 1 : production de spots'], $details['lots']);
        $this->assertSame('agrément de gardiennage exigé', $details['conditions']);
        $this->assertArrayNotHasKey('dossier_price', $details);
        $this->assertArrayNotHasKey('guarantee', $details);
    }

    public function test_a_quotidien_text_becomes_one_notice_per_heading(): void
    {
        $text = <<<'TEXT'
            SOMMAIRE du numéro 4542
            AVIS D'APPEL D'OFFRES NATIONAL pour la production audiovisuelle d'une campagne.
            Autorité contractante : Ministère de la communication.
            Référence N° 2026-14/MC/PRCP. Quotidien n°4542.
            DEMANDE DE PRIX relative à des fournitures de bureau pour le secrétariat général de l'administration.
        TEXT;

        $edition = new CollectedEdition('28', 'Quotidien n°4542', 'https://secop.test/4542.pdf', 4542, '2026-11-30');
        $notices = (new QuotidienNoticeParser(new NoticeDetailsParser, new RequiredDocumentsParser))->notices($text, $edition);

        $this->assertCount(2, $notices);
        $this->assertSame('N° 2026-14/MC/PRCP', $notices[0]->reference);
        $this->assertSame('Ministère de la communication', $notices[0]->authority);
        $this->assertSame(4542, $notices[0]->quotidienNumber);
        $this->assertSame('Demande de prix', $notices[1]->procedureType);
        $this->assertTrue($notices[0]->detailsRead);
    }

    public function test_a_response_that_is_not_a_pdf_stays_unread(): void
    {
        $this->assertNull((new PdfText)->read('{"content":[]}'));
    }

    public function test_a_french_date_is_read_without_inventing_the_day(): void
    {
        $this->assertSame('2026-11-30', Text::frenchDate('Lundi 30 novembre 2026'));
        $this->assertNull(Text::frenchDate('sans date'));
    }
}
