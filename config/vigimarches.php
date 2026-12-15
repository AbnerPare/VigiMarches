<?php

return [

    /*
    | Fuseau de la revue du jour : lancement à 3 h 30, livraison avant 5 h,
    | heure de Ouagadougou.
    */
    'timezone' => 'Africa/Ouagadougou',

    /*
    | Langues proposées dans l'en-tête. La première est la langue par défaut.
    */
    'locales' => [
        'fr' => 'Français',
        'en' => 'English',
    ],

    /*
    | Public contact form destination and map shown on the landing page.
    */
    'contact' => [
        'to' => env('CONTACT_EMAIL', env('MAIL_FROM_ADDRESS', 'hello@example.com')),
        'map' => [
            'lat' => (float) env('CONTACT_MAP_LAT', 12.3714),
            'lng' => (float) env('CONTACT_MAP_LNG', -1.5197),
            'label' => env('CONTACT_MAP_LABEL', 'Ouagadougou'),
        ],
    ],

    'revue' => [
        'starts_at' => '03:30',
        'due_at' => '05:00',
    ],

    'roles' => [
        'administrateur',
        'responsable',
        'contributeur',
        'lecteur',
        'abonne',
        'relais',
    ],

    /*
    | Un schéma PostgreSQL par entreprise. Le schéma public porte les
    | entreprises et les comptes. Les dossiers d'une entreprise n'entrent
    | pas dans l'analyse d'une autre.
    */
    'tenant_schema' => env('VIGIMARCHES_SCHEMA', 'public'),

    /*
    | Modèle hybride. Gemini Flash, palier gratuit, lit le volume :
    | classement et relecture des avis déjà publics. Claude Haiku rédige
    | les courts textes qu'une personne valide ensuite. Le coffre, les CV
    | et les prix ne partent pas. Plafond simulé : 40 $ par mois, 480 $ par an.
    */
    'ai' => [
        'monthly_usd' => 40,
        'flash' => [
            'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
            'key' => env('GEMINI_API_KEY'),
            'input_cents_per_million' => 0,
            'output_cents_per_million' => 0,
            'tasks' => ['qualification', 'extraction', 'classement'],
            'daily_calls' => (int) env('GEMINI_DAILY_CALLS', 200),
        ],
        'haiku' => [
            'model' => env('ANTHROPIC_MODEL', 'claude-haiku-5-5'),
            'key' => env('ANTHROPIC_API_KEY'),
            'input_cents_per_million' => 10,
            'output_cents_per_million' => 50,
            'assumed_input_tokens' => 1500,
            'assumed_output_tokens' => 400,
            'reviews_per_year' => 365,
            'redactions_per_year' => 52,
            'tasks' => ['revue', 'reponse', 'reglementation'],
            'daily_calls' => (int) env('ANTHROPIC_DAILY_CALLS', 50),
        ],
        // Notices sent per company and per run of the pre-qualification.
        'prequalification_batch' => (int) env('AI_PREQUALIFICATION_BATCH', 20),
        'fast_model' => env('INFOMANIAK_AI_MODEL_FAST'),
        'large_model' => env('INFOMANIAK_AI_MODEL_LARGE'),
        'embedding_model' => env('INFOMANIAK_AI_EMBEDDING_MODEL'),
        'embedding_batch' => (int) env('INFOMANIAK_AI_EMBEDDING_BATCH', 32),
        // Cosine distance beyond which a record is no longer considered close (0 = identical, 2 = opposite).
        'embedding_max_distance' => (float) env('INFOMANIAK_AI_EMBEDDING_MAX_DISTANCE', 0.5),
        // Responses are company work: they are embedded only when the model runs on a server you control.
        'embedding_private' => (bool) env('INFOMANIAK_AI_EMBEDDING_PRIVATE', false),
        'vision_model' => env('INFOMANIAK_AI_VISION_MODEL'),
        'whisper_model' => env('INFOMANIAK_AI_WHISPER_MODEL'),
        'monthly_limit' => env('INFOMANIAK_AI_MONTHLY_LIMIT'),
    ],

    'ocr' => [
        'language' => env('OCR_LANGUAGE', 'fra'),
        'tesseract' => env('TESSERACT_PATH'),
        'ocrmypdf' => env('OCRMYPDF_PATH'),
        'tessdata' => env('TESSDATA_PREFIX', 'C:\\xampp'),
    ],

    'documents' => [
        'libreoffice' => env('LIBREOFFICE_PATH'),
    ],

    'alerts' => [
        'reminders' => [10, 5, 2],
        'sms_sender' => env('SMS_SENDER', 'VigiMarches'),
        'sms_url' => env('SMS_URL'),
        'whatsapp_from' => env('WHATSAPP_FROM'),
        'whatsapp_url' => env('WHATSAPP_URL'),
    ],

    /*
    | Envoi de SMS par le service de messagerie de l'entreprise : une requête
    | HTTP réglable, sans fournisseur imposé. Sans SMS_URL, aucun SMS ne part.
    | Dans SMS_HEADERS, :token est remplacé par SMS_TOKEN.
    */
    'sms' => [
        'url' => env('SMS_URL'),
        'method' => env('SMS_METHOD', 'POST'),
        'format' => env('SMS_FORMAT', 'json'),
        'token' => env('SMS_TOKEN'),
        'headers' => env('SMS_HEADERS', 'Authorization: Bearer :token'),
        'sender' => env('SMS_SENDER', 'VigiMarches'),
        'to_field' => env('SMS_TO_FIELD', 'to'),
        'message_field' => env('SMS_MESSAGE_FIELD', 'message'),
        'sender_field' => env('SMS_SENDER_FIELD', 'from'),
        'timeout' => (int) env('SMS_TIMEOUT', 10),
    ],

    /*
    | Double authentification, facultative : chaque utilisateur l'active
    | depuis la page Sécurité de son profil.
    */
    'security' => [
        'trusted_device_days' => (int) env('TWO_FACTOR_TRUST_DAYS', 30),
        'sms_code_minutes' => 10,
        'recovery_codes' => 8,
    ],

    /*
    | Profil de départ de Filinfo, tel que le cahier des charges le décrit :
    | communication et domaines assimilés. Il se modifie dans l'écran
    | Qualification, sans changer le code.
    */
    'companies' => [
        [
            'name' => 'Filinfo',
            'slug' => 'filinfo',
            'schema_name' => 'filinfo',
            'profile' => [
                'domains' => [
                    'communication',
                    'audiovisuel',
                    'presse',
                    'publicité',
                    'communication institutionnelle',
                    'événementiel',
                    'édition',
                    'impression',
                    'supports',
                    'production de contenus',
                    'services SMS',
                ],
                'keywords' => [
                    'communication',
                    'audiovisuel',
                    'presse',
                    'publicité',
                    'événementiel',
                    'édition',
                    'impression',
                    'support',
                    'contenu',
                    'sms',
                    'film',
                    'radio',
                    'affichage',
                ],
                'regions' => [],
                'amount_min' => null,
                'amount_max' => null,
                'approvals' => [],
                'tax_regime' => 'TVA non applicable',
            ],
        ],
    ],

    /*
    | Collecte plusieurs fois par jour, avant la revue de 3 h 30 et
    | après les parutions de la journée. Les pages de presse, d'entreprises
    | et d'organisations s'ajoutent dans l'écran Avis, sans changer le code.
    */
    'collection' => [
        'times' => ['03:00', '08:00', '12:00', '16:00'],
        'sources' => [
            [
                'code' => 'secop',
                'name' => 'SECOP — revue des marchés publics',
                'category' => 'etat',
                'url' => 'https://secop-gateway.finances.bf/api/revue/publications/quotidiens?service=revue-ms',
                'official' => true,
                'collector' => 'secop',
            ],
            [
                'code' => 'dgcmef',
                'name' => 'DGCMEF — quotidien des marchés publics',
                'category' => 'etat',
                'url' => 'https://www.dgcmef.gov.bf/fr/revue-de-march-s-pour-tous',
                'official' => true,
                'collector' => 'dgcmef',
            ],
            [
                'code' => 'arcop-appels',
                'name' => 'ARCOP — appels et plans de passation',
                'category' => 'regulateur',
                'url' => 'https://www.arcop.bf/appels-doffres/',
                'official' => true,
                'collector' => 'arcop',
            ],
            [
                'code' => 'arcop-textes',
                'name' => 'ARCOP — décrets et textes',
                'category' => 'regulateur',
                'url' => 'https://www.arcop.bf/decrets/',
                'official' => true,
                'collector' => 'arcop',
            ],
            [
                'code' => 'fasomarches',
                'name' => 'FasoMarchés — fiches reprises du quotidien',
                'category' => 'agregateur',
                'url' => 'https://www.faso-marches.com.bf/marches/',
                'official' => false,
                'collector' => 'fasomarches',
            ],
            [
                'code' => 'ungm',
                'name' => 'UNGM — avis des Nations unies',
                'category' => 'bailleur',
                'url' => 'https://www.ungm.org/Public/Notice',
                'official' => false,
                'collector' => 'html',
            ],
            [
                'code' => 'banque-mondiale',
                'name' => 'Banque mondiale — avis de passation',
                'category' => 'bailleur',
                'url' => 'https://projects.worldbank.org/en/projects-operations/procurement',
                'official' => false,
                'collector' => 'html',
            ],
            [
                'code' => 'bad',
                'name' => 'Banque africaine de développement — avis',
                'category' => 'bailleur',
                'url' => 'https://www.afdb.org/en/documents/project-related-procurement',
                'official' => false,
                'collector' => 'html',
            ],
            [
                'code' => 'union-europeenne',
                'name' => 'Union européenne — appels à propositions',
                'category' => 'bailleur',
                'url' => 'https://ec.europa.eu/info/funding-tenders/opportunities/portal/screen/opportunities/calls-for-proposals',
                'official' => false,
                'collector' => 'html',
            ],
        ],
    ],

];
