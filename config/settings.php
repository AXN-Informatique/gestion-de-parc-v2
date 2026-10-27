<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Version
    |--------------------------------------------------------------------------
    |
    | Application version number...
    */

    'version' => trim(file_get_contents(base_path('version'))),

    /*
    |--------------------------------------------------------------------------
    | Application Author
    |--------------------------------------------------------------------------
    |
    | Le nom et l'URL de l'auteur de l'application (nous quoi :)
    |
    */

    'author_name' => 'AXN Informatique',

    'author_url' => 'https://www.axn.fr',

    /*
    |--------------------------------------------------------------------------
    | Application Year
    |--------------------------------------------------------------------------
    |
    | L'année de conception de l'application
    |
    */
    'conception_year' => '2026',

    /*
    |--------------------------------------------------------------------------
    | Multilingue
    |--------------------------------------------------------------------------
    |
    | Vous pouvez ici activer ou désactiver le support multilingue.
    |
    */

    'multilingual_enabled' => env('APP_MULTILINGUAL', false),

    /*
    |--------------------------------------------------------------------------
    | Send mail always to...
    |--------------------------------------------------------------------------
    |
    | Permet de définir une adresse email qui recevra tous les emails
    | envoyés par l'application.
    |
    | Cette adresse ne sera prise en compte que dans les environnements
    | autres que "production".
    |
    */

    'mail_always_to_address' => env('MAIL_ALWAYS_TO_ADDRESS', null),

    /*
    |--------------------------------------------------------------------------
    | Database encryption key
    |--------------------------------------------------------------------------
    |
    | Clé de chiffrement utilisée pour le chriffrage des attributs des modèles
    | "castés" encrypted.
    |
    | Après avoir été définie, cette clé ne dois JAMAIS être modifiée.
    |
    | Si elle est modifiée il ne sera alors plus possible
    | de déchiffrer les valeurs et retrouver les données intiales.
    |
    */

    'database_encryption_key' => env('DB_ENCRYPTION_KEY', null),

    /*
    |--------------------------------------------------------------------------
    | Trusted proxies
    |--------------------------------------------------------------------------
    |
    | Liste des "trusted proxies" pour l'application, utilisée
    | dans le middleware... TrustProxies
    |
    */

    'trusted_proxies' => [

        /*
         * Adresse IP du reseau Docker utilisée dans l'environnement local pour le développement.
         */
        env('APP_ENV') === 'local' ? env('DOCKER_NETWORK_GATEWAY', '') : '',
    ],

    /*
    |--------------------------------------------------------------------------
    | Prestation SEO
    |--------------------------------------------------------------------------
    |
    | Gestion des exceptions lors d'une prestation SEO (balisage H ...)
    |
    */

    'prestation_seo' => false,

];
