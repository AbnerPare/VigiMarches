<?php

return [

    /*
    | Fuseau de la revue du jour : lancement à 3 h 30, livraison avant 5 h,
    | heure de Ouagadougou.
    */
    'timezone' => 'Africa/Ouagadougou',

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

    'ai' => [
        'fast_model' => env('INFOMANIAK_AI_MODEL_FAST'),
        'large_model' => env('INFOMANIAK_AI_MODEL_LARGE'),
        'embedding_model' => env('INFOMANIAK_AI_EMBEDDING_MODEL'),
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
        'whatsapp_from' => env('WHATSAPP_FROM'),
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
        ],
    ],

];
