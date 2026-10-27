<?php

return [

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    // Chiffrement legacy gestion-de-parc (www/encrypter/), utilisé uniquement par
    // les commandes d'import de données de la migration (App\Services\Legacy\LegacyEncrypter).
    'legacy_encrypter' => [
        'first_key' => env('LEGACY_ENCRYPTER_FIRST_KEY', ''),
        'second_key' => env('LEGACY_ENCRYPTER_SECOND_KEY', ''),
        'cipher' => env('LEGACY_ENCRYPTER_CIPHER', 'AES-256-CBC'),
        'hmac_algo' => env('LEGACY_ENCRYPTER_HMAC_ALGO', 'sha256'),
    ],

];
