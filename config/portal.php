<?php

/*
| Réglages publics du portail. Rien de secret ici : ces valeurs sont
| affichées sur le site. Un lien vide n'est pas affiché.
*/
return [

    'owner' => env('PORTAL_OWNER', 'Mattéo Houdin'),

    /*
    | Référencement : hors production, robots.txt interdit tout le site
    | (évite l'indexation d'un site de test). PORTAL_INDEXABLE force le choix.
    */
    'seo' => [
        'indexable' => (bool) env('PORTAL_INDEXABLE', env('APP_ENV') === 'production'),
    ],

    'description' => env(
        'PORTAL_DESCRIPTION',
        'Projets, documentations techniques, bot Discord et services hébergés sur mon infrastructure.',
    ),

    'links' => [
        'github' => env('PORTAL_GITHUB_URL'),
        'linkedin' => env('PORTAL_LINKEDIN_URL'),
    ],

    /*
    | Rubriques publiques, dans l'ordre du menu. Une rubrique n'apparaît
    | (menu, raccourcis, liens « voir tout ») que si sa route existe :
    | elles s'ajoutent au fil de la phase 4, sans lien mort entre-temps.
    */
    'sections' => [
        ['key' => 'portfolio', 'route' => 'portfolio.index', 'label' => 'Portfolio', 'description' => 'Parcours, compétences, missions'],
        ['key' => 'docs', 'route' => 'docs.index', 'label' => 'Docs', 'description' => 'Procédures et notes techniques'],
        ['key' => 'bot', 'route' => 'bot.index', 'label' => 'Bot Discord', 'description' => 'Fonctionnalités et évolutions'],
        ['key' => 'projects', 'route' => 'projects.index', 'label' => 'Projets', 'description' => 'Applications, scripts, expériences'],
        ['key' => 'services', 'route' => 'services.index', 'label' => 'Services', 'description' => 'Ce qui tourne, et son état'],
    ],

    /*
    | Médias envoyés depuis l'admin. Les images (JPEG, PNG, WebP) sont
    | réencodées en WebP, métadonnées retirées ; les autres fichiers sont
    | privés et servis après vérification des droits. SVG refusé (XSS).
    | La limite PHP (upload_max_filesize, post_max_size) doit être au moins
    | égale à max_kb.
    */
    /*
    | Synchronisation des dépôts GitHub publics (toutes les heures). Le compte
    | est déduit du lien GitHub des paramètres si PORTAL_GITHUB_USERNAME est vide.
    | Les dépôts privés ne sont jamais lus. Jeton : config/services.php.
    */
    'github' => [
        'sync_enabled' => (bool) env('PORTAL_GITHUB_SYNC', true),
        'username' => env('PORTAL_GITHUB_USERNAME'),
        'include_forks' => (bool) env('PORTAL_GITHUB_FORKS', false),
    ],

    'media' => [
        'max_kb' => 10240,
        'image_widths' => [480, 960, 1600],
        'image_max_pixels' => 40_000_000,
        // Extension => types MIME réels acceptés (détectés sur le contenu).
        'documents' => [
            'pdf' => ['application/pdf'],
            'txt' => ['text/plain'],
            'md' => ['text/plain', 'text/markdown'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
            'odt' => ['application/vnd.oasis.opendocument.text'],
            'ods' => ['application/vnd.oasis.opendocument.spreadsheet'],
            'odp' => ['application/vnd.oasis.opendocument.presentation'],
            'zip' => ['application/zip'],
            // Fichiers Packet Tracer : format propriétaire, sans signature reconnue.
            'pkt' => ['application/octet-stream'],
        ],
        'images' => [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'webp' => ['image/webp'],
        ],
    ],

    /*
    | Surveillance des services. Vérification HTTP intégrée : services en
    | surveillance « http », toutes les 5 minutes (portal:check-services).
    */
    'monitoring' => [
        'http_enabled' => (bool) env('PORTAL_HTTP_CHECKS', true),
        'timeout_seconds' => 5,
        // Au-delà, un service qui répond est affiché « dégradé ».
        'slow_ms' => (int) env('PORTAL_HTTP_SLOW_MS', 2000),
    ],

    // Sans signal du bot depuis ce délai, il est affiché hors ligne.
    'bot_offline_after_minutes' => 3,

];
