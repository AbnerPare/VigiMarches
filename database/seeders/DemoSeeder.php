<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\SourceCategory;
use App\Enums\UserRole;
use App\Models\AiCall;
use App\Models\AiProposal;
use App\Models\Alert;
use App\Models\Appeal;
use App\Models\BidResponse;
use App\Models\Buyer;
use App\Models\BuyerTouch;
use App\Models\Company;
use App\Models\Competitor;
use App\Models\ContractEvent;
use App\Models\Decision;
use App\Models\Edition;
use App\Models\Notice;
use App\Models\NoticeSighting;
use App\Models\Outcome;
use App\Models\Participation;
use App\Models\Qualification;
use App\Models\Registration;
use App\Models\Regulation;
use App\Models\RelaisReport;
use App\Models\Review;
use App\Models\Source;
use App\Models\Subscriber;
use App\Models\SubscriberAlert;
use App\Models\User;
use App\Models\UserGroup;
use App\Models\VaultItem;
use App\Models\VaultReminder;
use App\Models\WorkTask;
use App\Services\Qualification\CompanyDirectory;
use Faker\Factory as FakerFactory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Fake data in every module, to try the application by hand.
 *
 * Run: php artisan db:seed --class=DemoSeeder
 * Every demo record carries a marker (company slug, "demo:" fingerprint, demo e-mail domain, "Démo · " name),
 * so a second run first removes the previous demo data and never touches real records.
 */
class DemoSeeder extends Seeder
{
    public const COMPANY_SLUG = 'demo-medias';

    public const FINGERPRINT = 'demo:';

    public const EMAIL_DOMAIN = 'demo.vigimarches.local';

    public const NAME_PREFIX = 'Démo · ';

    public const PASSWORD = 'password';

    private const OBJECTS = [
        ['Production de films institutionnels pour la promotion du tourisme', 'Office national du tourisme burkinabè', 'audiovisuel'],
        ['Conception et diffusion de spots radio de sensibilisation sur la vaccination', 'Ministère de la Santé', 'communication'],
        ['Couverture médiatique des journées nationales du paysan', 'Ministère de l’Agriculture', 'presse'],
        ['Impression de supports de communication et de visibilité', 'Projet de Sécurité de l’Eau', 'impression'],
        ['Organisation de la cérémonie de lancement du programme d’emploi des jeunes', 'Agence nationale pour l’emploi', 'événementiel'],
        ['Acquisition de matériels audiovisuels et d’équipements de studio radio', 'Radiodiffusion Télévision du Burkina', 'audiovisuel'],
        ['Campagne d’affichage grand format sur la sécurité routière', 'Office national de la sécurité routière', 'publicité'],
        ['Édition et impression du rapport annuel de performance', 'Cour des comptes', 'édition'],
        ['Service d’envoi de SMS de masse pour l’information des usagers', 'Caisse nationale de sécurité sociale', 'services SMS'],
        ['Production de contenus numériques pour les réseaux sociaux', 'Ministère de la Communication', 'production de contenus'],
        ['Réalisation d’un documentaire sur la cohésion sociale', 'Haut conseil pour la réconciliation', 'audiovisuel'],
        ['Gardiennage et sécurité des locaux de la direction régionale', 'Direction régionale de l’Éducation du Centre', null],
        ['Fourniture de pauses-café et déjeuners pour les ateliers', 'Centre hospitalier régional de Koudougou', null],
        ['Travaux de réhabilitation de la salle de conférence', 'Commune de Bobo-Dioulasso', null],
        ['Entretien et nettoyage des bâtiments administratifs', 'Université Joseph Ki-Zerbo', null],
        ['Communication institutionnelle et relations presse du ministère', 'Ministère de l’Économie et des Finances', 'communication institutionnelle'],
        ['Couverture photo et vidéo des sessions du conseil municipal', 'Commune de Ouagadougou', 'audiovisuel'],
        ['Conception d’une identité visuelle et d’une charte graphique', 'Agence de promotion des exportations', 'communication'],
        ['Fourniture de mobilier de bureau', 'Direction générale des impôts', null],
        ['Diffusion d’annonces dans la presse écrite nationale', 'Autorité de régulation de la commande publique', 'presse'],
    ];

    private const PROCEDURES = ['Appel d’offres ouvert', 'Demande de prix', 'Demande de propositions', 'Manifestation d’intérêt'];

    private const REQUIREMENTS = [
        'Attestation de situation fiscale',
        'Attestation de la Caisse nationale de sécurité sociale',
        'Attestation de non engagement au Trésor public',
        'Registre du commerce et du crédit mobilier',
        'Agrément technique du ministère de la Communication',
        'Garantie de soumission',
        'Liste du personnel clé avec CV',
        'Références de marchés similaires',
    ];

    private Generator $faker;

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Les données de démonstration ne se chargent pas en production.');
        }

        $this->faker = FakerFactory::create('fr_FR');
        $this->faker->seed(2026);

        DB::transaction(function (): void {
            $this->forget();

            $filinfo = app(CompanyDirectory::class)->filinfo();
            $demo = $this->company();
            $this->users($filinfo, $demo);

            $source = $this->source();
            $notices = $this->notices($source);
            $buyers = $this->buyers($notices);
            $this->competitors();
            $this->subscribers($notices);
            $this->relais();

            foreach ([$demo, $filinfo] as $company) {
                $this->qualifications($company, $notices);
                $this->decisions($company, $notices);
                $this->tasks($company, $notices);
                $this->alerts($company, $notices);
                $this->proposals($company, $notices);
            }

            $this->responses($demo, $notices);
            $this->registrations($demo, $notices);
            $this->vault($demo);
            $this->reviews($demo);
            $outcomes = $this->outcomes($demo, $notices);
            $this->execution($demo, $outcomes);
            $this->appeals($demo, $outcomes);
            $this->regulations($demo);
            $this->aiCalls($demo);
            $this->touches($buyers);
        });

        $this->command?->info('Données de démonstration chargées. Comptes : *@'.self::EMAIL_DOMAIN.', mot de passe : '.self::PASSWORD.'.');
        $this->command?->info('Choisissez « Démo Médias » dans le sélecteur d’entreprise pour voir tous les modules remplis.');
    }

    /**
     * Removes the previous demo data only, through its markers.
     */
    private function forget(): void
    {
        Company::query()->where('slug', self::COMPANY_SLUG)->get()->each(function (Company $company): void {
            User::query()->where('company_id', $company->id)->delete();
            $company->delete();
        });
        User::query()->where('email', 'like', '%@'.self::EMAIL_DOMAIN)->delete();
        Notice::query()->where('fingerprint', 'like', self::FINGERPRINT.'%')->delete();
        Source::query()->where('code', 'demo')->delete();
        Buyer::query()->where('name', 'like', self::NAME_PREFIX.'%')->delete();
        Competitor::query()->where('name', 'like', self::NAME_PREFIX.'%')->delete();
        Subscriber::query()->where('email', 'like', '%@'.self::EMAIL_DOMAIN)->delete();
        RelaisReport::query()->where('path', 'like', 'demo/%')->delete();
    }

    private function company(): Company
    {
        return Company::query()->create([
            'name' => 'Démo Médias',
            'slug' => self::COMPANY_SLUG,
            'schema_name' => 'demo_medias',
            'legal_name' => 'Démo Médias SARL',
            'legal_form' => 'SARL',
            'ifu' => '00123456X',
            'rccm' => 'BF-OUA-2019-B-12345',
            'address' => 'Avenue Kwame Nkrumah, secteur 4',
            'city' => 'Ouagadougou',
            'phone' => '+226 25 30 00 00',
            'email' => 'contact@'.self::EMAIL_DOMAIN,
            'website' => 'https://demo-medias.example',
            'representative_name' => 'Awa Ouédraogo',
            'representative_title' => 'Gérante',
            'bank_name' => 'Banque de démonstration du Faso',
            'bank_account' => 'BF000 01001 000000000001 23',
            'profile' => [
                'domains' => ['audiovisuel', 'communication', 'presse', 'événementiel'],
                'keywords' => ['film', 'spot', 'radio', 'documentaire', 'couverture médiatique', 'affichage'],
                'regions' => ['Centre', 'Hauts-Bassins', 'Centre-Ouest'],
                'approvals' => ['Agrément technique du ministère de la Communication'],
                'amount_min' => 2000000,
                'amount_max' => 150000000,
            ],
        ]);
    }

    private function users(Company $filinfo, Company $demo): void
    {
        $accounts = [
            ['Responsable Démo', 'responsable', UserRole::Responsable, $demo],
            ['Contributeur Démo', 'contributeur', UserRole::Contributeur, $demo],
            ['Lecteur Démo', 'lecteur', UserRole::Lecteur, $demo],
            ['Relais Démo', 'relais', UserRole::Relais, $demo],
            ['Responsable Filinfo Démo', 'responsable.filinfo', UserRole::Responsable, $filinfo],
            ['Contributeur Filinfo Démo', 'contributeur.filinfo', UserRole::Contributeur, $filinfo],
        ];

        foreach ($accounts as [$name, $login, $role, $company]) {
            User::query()->create([
                'name' => $name,
                'email' => $login.'@'.self::EMAIL_DOMAIN,
                'password' => self::PASSWORD,
                'group_id' => UserGroup::idFor($role),
                'company_id' => $company->id,
            ])->forceFill(['email_verified_at' => now()])->save();
        }
    }

    private function source(): Source
    {
        return Source::query()->create([
            'code' => 'demo',
            'name' => self::NAME_PREFIX.'Quotidien des marchés publics',
            'category' => SourceCategory::Etat,
            'url' => 'https://demo.example/quotidien',
            'collector' => 'demo',
            'official' => true,
            'active' => false,
            'last_collected_at' => now()->subHours(3),
        ]);
    }

    /**
     * @return Collection<int, Notice>
     */
    private function notices(Source $source): Collection
    {
        $editions = collect(range(0, 4))->map(fn (int $day): Edition => Edition::query()->create([
            'source_id' => $source->id,
            'external_key' => 'demo-'.(4600 + $day),
            'number' => 4600 + $day,
            'title' => 'Quotidien n° '.(4600 + $day).' (démo)',
            'published_on' => today()->subDays(4 - $day),
            'retrieved_at' => now()->subDays(4 - $day)->setTime(3, 5),
            'document_url' => 'https://demo.example/quotidien/'.(4600 + $day).'.pdf',
            'text_status' => 'lu',
        ]));

        $kinds = ['avis', 'avis', 'avis', 'avis', 'rectificatif', 'resultat'];

        return collect(self::OBJECTS)->map(function (array $row, int $index) use ($editions, $kinds): Notice {
            [$object, $authority] = $row;
            $edition = $editions[$index % $editions->count()];
            $deadline = today()->addDays([-6, -1, 0, 2, 3, 5, 7, 9, 12, 15, 18, 21, 25, 30][$index % 14]);
            $amount = $this->faker->numberBetween(4, 180) * 1000000;
            $lots = $index % 4 === 0 ? [
                'Lot 1 : '.$object.' – zone Centre',
                'Lot 2 : '.$object.' – zone Hauts-Bassins',
            ] : [];

            $notice = Notice::query()->create([
                'fingerprint' => self::FINGERPRINT.($index + 1),
                'kind' => $kinds[$index % count($kinds)],
                'reference' => sprintf('N°2026-%03d/%s/PRM', 100 + $index, strtoupper($this->faker->lexify('???'))),
                'authority' => $authority,
                'object' => $object,
                'procedure_type' => self::PROCEDURES[$index % count(self::PROCEDURES)],
                'quotidien_number' => $edition->number,
                'published_on' => $edition->published_on,
                'deadline_on' => $deadline,
                'requirements' => collect(self::REQUIREMENTS)->shuffle($index)->take(4 + $index % 3)
                    ->map(fn (string $label, int $position): array => ['kind' => $position === 0 && $index % 3 === 0 ? 'retirer' : 'remettre', 'label' => $label])
                    ->values()->all(),
                'details' => array_filter([
                    'estimated_amount' => number_format($amount, 0, ',', ' ').' FCFA',
                    'dossier_price' => number_format(20000 + 10000 * ($index % 5), 0, ',', ' ').' FCFA',
                    'guarantee' => 'Garantie de soumission de '.number_format(intdiv($amount, 50), 0, ',', ' ').' FCFA',
                    'deadline_time' => ['09 heures 00', '10 heures 00', '09 heures 30'][$index % 3],
                    'withdrawal_place' => 'Secrétariat de la personne responsable des marchés, '.$authority,
                    'submission_place' => 'Salle de réunion de la direction des marchés publics',
                    'conditions' => $index % 2 === 0 ? 'Participation ouverte aux entreprises en règle vis-à-vis de l’administration.' : null,
                    'lots' => $lots ?: null,
                ]),
            ]);

            NoticeSighting::query()->create([
                'notice_id' => $notice->id,
                'source_id' => $edition->source_id,
                'edition_id' => $edition->id,
                'url' => $edition->document_url.'#avis-'.($index + 1),
                'retrieved_at' => $edition->retrieved_at,
            ]);

            return $notice;
        });
    }

    /**
     * @param  Collection<int, Notice>  $notices
     * @return Collection<int, Buyer>
     */
    private function buyers(Collection $notices): Collection
    {
        return $notices->pluck('authority')->unique()->take(8)->values()->map(fn (string $authority): Buyer => Buyer::query()->create([
            'name' => self::NAME_PREFIX.$authority,
            'contact_name' => $this->faker->name(),
            'function_name' => 'Personne responsable des marchés',
            'address' => $this->faker->streetAddress().', Ouagadougou',
            'phone' => '+226 '.$this->faker->numerify('7# ## ## ##'),
            'email' => 'prm.'.$this->faker->unique()->numerify('###').'@'.self::EMAIL_DOMAIN,
            'withdrawal_place' => 'Secrétariat de la PRM',
            'submission_place' => 'Salle de réunion de la direction des marchés',
        ]));
    }

    /**
     * @param  Collection<int, Buyer>  $buyers
     */
    private function touches(Collection $buyers): void
    {
        $kinds = ['contact', 'rendez_vous', 'presentation', 'echange'];

        foreach ($buyers as $index => $buyer) {
            foreach (range(0, $index % 3) as $step) {
                BuyerTouch::query()->create([
                    'buyer_id' => $buyer->id,
                    'kind' => $kinds[($index + $step) % 4],
                    'note' => $this->faker->randomElement([
                        'Présentation de nos références audiovisuelles.',
                        'Point sur le calendrier des prochains marchés.',
                        'Remise de la plaquette de l’entreprise.',
                        'Échange sur les critères d’évaluation.',
                    ]),
                    'happened_on' => today()->subDays(5 + 9 * $step + $index),
                    'owner_name' => 'Awa Ouédraogo',
                ]);
            }
        }
    }

    private function competitors(): void
    {
        foreach (['Sahel Production', 'Faso Com Plus', 'Burkina Image', 'Lumière d’Afrique', 'Médias Horizon'] as $index => $name) {
            $competitor = Competitor::query()->create(['name' => self::NAME_PREFIX.$name]);

            foreach (range(1, 3 + $index % 2) as $step) {
                $forecast = $this->faker->numberBetween(5, 90) * 1000000;
                $read = (int) round($forecast * $this->faker->randomFloat(2, 0.82, 1.05));

                Participation::query()->create([
                    'competitor_id' => $competitor->id,
                    'authority' => self::OBJECTS[($index * 3 + $step) % count(self::OBJECTS)][1],
                    'object' => self::OBJECTS[($index * 3 + $step) % count(self::OBJECTS)][0],
                    'lot' => $step % 2 === 0 ? 'Lot '.$step : null,
                    'forecast_amount' => (string) $forecast,
                    'read_amount' => (string) $read,
                    'corrected_amount' => (string) $read,
                    'rank' => ($index + $step) % 4 + 1,
                    'won' => ($index + $step) % 4 === 0,
                    'motive' => ($index + $step) % 4 === 0 ? 'Offre conforme la moins disante.' : 'Offre classée après l’attributaire.',
                    'grouping' => $step === 3 ? 'Groupement avec '.$this->faker->company() : null,
                    'source_note' => 'Procès-verbal publié dans le Quotidien (démo).',
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, Notice>  $notices
     */
    private function subscribers(Collection $notices): void
    {
        foreach (range(1, 6) as $index) {
            $subscriber = Subscriber::query()->create([
                'name' => $this->faker->name(),
                'email' => 'abonne'.$index.'@'.self::EMAIL_DOMAIN,
                'phone' => '+226 '.$this->faker->numerify('6# ## ## ##'),
                'domains' => $this->faker->randomElements(['audiovisuel', 'communication', 'BTP', 'fournitures', 'presse'], 2),
                'regions' => $this->faker->randomElements(['Centre', 'Hauts-Bassins', 'Nord', 'Est'], 1),
                'status' => $index <= 4 ? 'valide' : 'en_attente',
                'validated_at' => $index <= 4 ? now()->subDays($index) : null,
            ]);

            if ($index <= 3) {
                $notice = $notices[$index];
                SubscriberAlert::query()->create([
                    'subscriber_id' => $subscriber->id,
                    'notice_id' => $notice->id,
                    'status' => $index === 1 ? 'validee_non_envoyee' : 'en_attente',
                    'body' => $notice->object.' – date limite '.$notice->deadline_on?->format('d/m/Y').'.',
                ]);
            }
        }
    }

    private function relais(): void
    {
        foreach (['Bobo-Dioulasso', 'Koudougou', 'Ouahigouya'] as $index => $place) {
            RelaisReport::query()->create([
                'path' => 'demo/relais-'.($index + 1).'.jpg',
                'place' => $place,
                'note' => 'Avis affiché au tableau de la mairie (démo).',
                'read_text' => 'Avis de demande de prix pour la couverture médiatique des activités communales de '.$place.'.',
                'captured_at' => now()->subDays($index + 1)->setTime(9, 30),
                'status' => ['recu', 'valide', 'doublon'][$index],
            ]);
        }
    }

    /**
     * @param  Collection<int, Notice>  $notices
     */
    private function qualifications(Company $company, Collection $notices): void
    {
        foreach ($notices->take(16) as $index => $notice) {
            $relevant = self::OBJECTS[$index][2] !== null;

            Qualification::query()->create([
                'company_id' => $company->id,
                'notice_id' => $notice->id,
                'score' => $relevant ? 40 + ($index * 7) % 60 : 0,
                'justification' => $relevant
                    ? 'Lignes du profil écrites dans l’avis : '.self::OBJECTS[$index][2].'. Le montant prévisionnel est dans la fourchette du profil.'
                    : 'Aucune ligne du profil n’est écrite dans l’avis.',
                'opportunity' => $index % 3 === 0 ? 55 + $index : null,
                'status' => match (true) {
                    $index < 6 => 'proposee',
                    $relevant => 'retenu',
                    default => 'ecarte',
                },
                'validated_at' => $index < 6 ? null : now()->subDays($index % 5),
            ]);
        }
    }

    /**
     * @param  Collection<int, Notice>  $notices
     */
    private function decisions(Company $company, Collection $notices): void
    {
        $choices = ['repondre', 'repondre', 'repondre', 'repondre', 'groupement', 'sous_traitance', 'attendre', 'renoncer'];

        foreach ($notices->take(count($choices))->values() as $index => $notice) {
            Decision::query()->create([
                'company_id' => $company->id,
                'notice_id' => $notice->id,
                'interest' => 'Domaine au cœur de notre activité, acheteur régulier.',
                'capacity' => 'Équipe de tournage disponible sur la période.',
                'pieces_note' => $index === 2 ? 'Attestation CNSS à renouveler avant le dépôt.' : 'Pièces administratives à jour.',
                'partners' => $choices[$index] === 'groupement' ? 'Groupement avec Sahel Production.' : null,
                'risks' => 'Délai d’exécution court.',
                'choice' => $choices[$index],
                'motive' => $choices[$index] === 'renoncer' ? 'Caution trop élevée pour notre trésorerie actuelle.' : 'Marché aligné sur nos références récentes.',
                'author_name' => 'Awa Ouédraogo',
                'decided_at' => now()->subDays($index + 1),
            ]);
        }
    }

    /**
     * @param  Collection<int, Notice>  $notices
     */
    private function tasks(Company $company, Collection $notices): void
    {
        foreach ($notices->slice(5, 3)->values() as $offset => $notice) {
            $deadline = $notice->deadline_on ?? today()->addDays(10);

            foreach (['Retrait du dossier' => 10, 'Montage de l’offre technique' => 6, 'Relecture et signature' => 2, 'Dépôt' => 0] as $label => $daysBefore) {
                $due = $deadline->copy()->subDays($daysBefore);

                WorkTask::query()->create([
                    'company_id' => $company->id,
                    'notice_id' => $notice->id,
                    'label' => $label,
                    'due_on' => $due,
                    'status' => $due->isPast() && $offset !== 1 ? 'faite' : 'a_faire',
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, Notice>  $notices
     */
    private function alerts(Company $company, Collection $notices): void
    {
        foreach ($notices->slice(6, 4)->values() as $index => $notice) {
            Alert::query()->create([
                'company_id' => $company->id,
                'notice_id' => $notice->id,
                'offset_days' => [7, 3, 1, 0][$index],
                'channel' => ['courriel', 'whatsapp', 'sms', 'courriel'][$index],
                'remind_on' => today()->subDays($index),
                'status' => ['Envoyé', 'WhatsApp non configuré.', 'SMS non configuré.', 'Courriel conservé dans le journal : aucun serveur configuré.'][$index],
                'detail' => $index === 0 ? 'responsable@'.self::EMAIL_DOMAIN : null,
            ]);
        }
    }

    /**
     * @param  Collection<int, Notice>  $notices
     */
    private function proposals(Company $company, Collection $notices): void
    {
        foreach ($notices->slice(14, 6)->values() as $index => $notice) {
            $keep = self::OBJECTS[$index + 14][2] !== null;

            AiProposal::query()->create([
                'company_id' => $company->id,
                'notice_id' => $notice->id,
                'task' => 'qualification',
                'verdict' => $keep ? AiProposal::KEEP : AiProposal::DROP,
                'confidence' => $keep ? 70 + $index * 4 : 85,
                'motive' => $keep ? 'L’objet relève du domaine '.self::OBJECTS[$index + 14][2].' du profil.' : 'L’objet ne correspond à aucun domaine du profil.',
                'quote' => $notice->object,
                'status' => $index < 4 ? AiProposal::PENDING : ($index === 4 ? AiProposal::ACCEPTED : AiProposal::REJECTED),
                'decided_at' => $index < 4 ? null : now()->subDay(),
            ]);
        }
    }

    /**
     * @param  Collection<int, Notice>  $notices
     */
    private function responses(Company $company, Collection $notices): void
    {
        foreach ($notices->slice(0, 4)->values() as $index => $notice) {
            BidResponse::query()->create([
                'company_id' => $company->id,
                'notice_id' => $notice->id,
                'title' => 'Offre technique – '.$notice->object,
                'source_text' => 'Méthodologie : repérages, tournage en deux équipes, montage, validation par le maître d’ouvrage, diffusion.',
                'gaps' => $index % 2 === 0 ? ['Attestation CNSS expirée', 'CV du réalisateur à signer'] : [],
                'status' => $index < 2 ? 'proposee' : 'validee',
                'validated_at' => $index < 2 ? null : now()->subDays($index),
            ]);
        }
    }

    /**
     * @param  Collection<int, Notice>  $notices
     */
    private function registrations(Company $company, Collection $notices): void
    {
        foreach (['Commune de Ouagadougou', 'Agence nationale pour l’emploi', 'Ministère de la Santé'] as $index => $structure) {
            Registration::query()->create([
                'company_id' => $company->id,
                'notice_id' => $notices[10 + $index]->id,
                'structure' => $structure,
                'domains' => ['audiovisuel', 'communication'],
                'deposited_on' => today()->subMonths($index + 1),
                'valid_until' => today()->addMonths(11 - 5 * $index),
                'receipt' => 'Récépissé n° '.(300 + $index),
                'status' => $index === 0 ? 'proposee' : 'validee',
            ]);
        }
    }

    private function vault(Company $company): void
    {
        $items = [
            ['piece', 'Attestation de situation fiscale', 'Direction générale des impôts', null, 20],
            ['piece', 'Attestation CNSS', 'Caisse nationale de sécurité sociale', null, -5],
            ['piece', 'Attestation de non engagement au Trésor', 'Trésor public', null, 60],
            ['attestation', 'Bonne fin – Spots radio vaccination 2025', 'Ministère de la Santé', 12500000, null],
            ['piece', 'Registre du commerce (RCCM)', 'Tribunal de commerce', null, null],
            ['piece', 'Agrément technique Communication', 'Ministère de la Communication', null, 200],
            ['reference', 'Documentaire « Faso, terre d’accueil »', 'Office national du tourisme', 38000000, null],
            ['reference', 'Campagne radio vaccination 2025', 'Ministère de la Santé', 12500000, null],
            ['cv', 'CV – Réalisateur principal', '12 ans d’expérience, 40 films institutionnels', null, null],
            ['cv', 'CV – Chef opérateur', '8 ans d’expérience, drone certifié', null, null],
            ['moyen', 'Caméra cinéma 6K et kit lumière', 'Matériel propre de l’entreprise', 45000000, null],
            ['tarif', 'Tarif journée de tournage', 'Équipe de 4 personnes, matériel compris', 750000, null],
            ['texte', 'Présentation de l’entreprise', 'Texte type pour les offres techniques', null, null],
        ];

        foreach ($items as [$kind, $label, $detail, $amount, $expiresIn]) {
            $item = VaultItem::query()->create([
                'company_id' => $company->id,
                'kind' => $kind,
                'label' => $label,
                'detail' => $detail,
                'amount' => $amount,
                'expires_on' => $expiresIn === null ? null : today()->addDays($expiresIn),
            ]);

            if ($expiresIn !== null && $expiresIn <= 60) {
                VaultReminder::query()->create([
                    'vault_item_id' => $item->id,
                    'remind_on' => today()->addDays(max(-5, $expiresIn - 15)),
                    'status' => 'À renouveler avant le '.today()->addDays($expiresIn)->format('d/m/Y').'.',
                ]);
            }
        }
    }

    private function reviews(Company $company): void
    {
        foreach (range(0, 4) as $day) {
            Review::query()->create([
                'company_id' => $company->id,
                'review_on' => today()->subDays($day),
                'status' => $day === 0 ? 'proposee' : 'validee',
                'notice_count' => 3 + ($day * 2) % 5,
                'validated_at' => $day === 0 ? null : today()->subDays($day)->setTime(5, 0),
            ]);
        }
    }

    /**
     * @param  Collection<int, Notice>  $notices
     * @return Collection<int, Outcome>
     */
    private function outcomes(Company $company, Collection $notices): Collection
    {
        $rows = [
            [0, 'attribue', 1, 'Offre technique la mieux notée.', 'Démo Médias SARL'],
            [2, 'attribue', 1, 'Offre conforme la moins disante.', 'Démo Médias SARL'],
            [6, 'rejete', 3, 'Expérience du chef de projet jugée insuffisante.', 'Sahel Production'],
            [9, 'rejete', 2, 'Écart de prix de 8 % avec l’attributaire.', 'Faso Com Plus'],
            [16, 'infructueux', null, 'Aucune offre conforme.', null],
            [17, 'attribue', 1, 'Seule offre conforme.', 'Démo Médias SARL'],
        ];

        return collect($rows)->map(function (array $row) use ($company, $notices): Outcome {
            [$index, $result, $rank, $motive, $winner] = $row;
            $notice = $notices[$index];
            $published = today()->subDays(3 + $index);

            return Outcome::query()->create([
                'company_id' => $company->id,
                'notice_id' => $notice->id,
                'authority' => $notice->authority,
                'object' => $notice->object,
                'result' => $result,
                'rank' => $rank,
                'motive' => $motive,
                'published_on' => $published,
                'appeal_on' => $result === 'rejete' ? $published->copy()->addDays(10) : null,
                'winner_name' => $winner,
                'source_text' => 'Résultat provisoire publié dans le Quotidien (démo). Délai de recours de 10 jours.',
            ]);
        });
    }

    /**
     * @param  Collection<int, Outcome>  $outcomes
     */
    private function execution(Company $company, Collection $outcomes): void
    {
        $steps = [
            ['Signature du contrat', 'contrat', -20, null, true],
            ['Ordre de service de démarrer', 'ordre', -15, null, true],
            ['Livraison du premier montage', 'livrable', 5, null, false],
            ['Réception provisoire', 'reception', 20, null, false],
            ['Facture n° 2026-041', 'facture', 25, 12500000, false],
            ['Paiement du solde', 'paiement', 45, 12500000, false],
        ];

        foreach ($outcomes->where('result', 'attribue')->values() as $offset => $outcome) {
            foreach ($steps as [$title, $kind, $days, $amount, $done]) {
                $due = today()->addDays($days - 10 * $offset);

                ContractEvent::query()->create([
                    'company_id' => $company->id,
                    'outcome_id' => $outcome->id,
                    'title' => $title,
                    'kind' => $kind,
                    'due_on' => $due,
                    'amount' => $amount,
                    'note' => $kind === 'facture' ? 'TVA non applicable.' : null,
                    'done_on' => $done || $due->isPast() ? $due : null,
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, Outcome>  $outcomes
     */
    private function appeals(Company $company, Collection $outcomes): void
    {
        foreach ($outcomes->where('result', 'rejete')->values() as $outcome) {
            Appeal::query()->create([
                'company_id' => $company->id,
                'outcome_id' => $outcome->id,
                'title' => 'Recours gracieux – '.$outcome->object,
                'article' => 'Article 39 du décret portant procédures de passation',
                'proof' => 'Le procès-verbal ne motive pas l’écart de note technique.',
                'source' => 'Quotidien des marchés publics (démo)',
                'status' => 'interne',
            ]);
        }
    }

    private function regulations(Company $company): void
    {
        $texts = [
            ['Décret portant réglementation de la commande publique', 'ARCOP', 'Fixe les seuils, les procédures et les délais de recours.', 'Respecter le délai de recours de 10 jours.'],
            ['Arrêté sur les pièces administratives exigibles', 'Ministère de l’Économie', 'Liste les attestations à fournir et leur durée de validité.', 'Renouveler l’attestation CNSS tous les trois mois.'],
            ['Circulaire sur la dématérialisation des offres', 'DGCMEF', 'Prévoit le dépôt électronique pour certains marchés.', 'Préparer une version PDF signée de chaque pièce.'],
            ['Note sur la préférence nationale', 'ARCOP', 'Accorde une marge de préférence aux entreprises nationales.', 'Mentionner la nationalité de l’entreprise dans l’offre.'],
        ];

        foreach ($texts as $index => [$title, $source, $summary, $obligations]) {
            Regulation::query()->create([
                'company_id' => $company->id,
                'title' => $title,
                'source' => $source,
                'published_on' => today()->subMonths($index + 1),
                'summary' => $summary,
                'obligations' => $obligations,
                'body' => $summary.' '.$obligations,
                'status' => $index < 2 ? 'validee' : 'proposee',
                'validated_at' => $index < 2 ? now()->subWeeks($index + 1) : null,
            ]);
        }
    }

    private function aiCalls(Company $company): void
    {
        foreach (range(0, 11) as $index) {
            $failed = $index === 7;
            $haiku = $index % 5 === 0;

            AiCall::query()->create([
                'company_id' => $company->id,
                'task' => $haiku ? 'revue' : 'qualification',
                'lane' => $haiku ? 'haiku' : 'flash',
                'model' => $haiku ? 'claude-haiku-5-5' : 'gemini-3.5-flash-lite',
                'input_tokens' => $failed ? 0 : 1100 + $index * 37,
                'output_tokens' => $failed ? 0 : 80 + $index * 5,
                'cost_millionths' => $haiku && ! $failed ? 340 + $index * 3 : 0,
                'outcome' => $failed ? AiCall::FAILED : AiCall::SUCCEEDED,
                'error' => $failed ? 'HTTP 429' : null,
            ])->forceFill(['created_at' => Carbon::now()->subHours($index * 5)])->save();
        }
    }
}
