<?php

return [

    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
            'throw' => false,
            'serve' => true,
            'report' => false,
        ],

        'images' => [
            'driver' => 'local',
            'root' => storage_path('app/images'),
        ],

        // Fichiers joints des procédures documentaires (legacy
        // `_procedure_fichier/`, servi par un script et non par une URL
        // directe). Disque privé, hors `public/` : les documents ne sont
        // accessibles que par la route de téléchargement, qui repasse par la
        // policy de la procédure.
        'procedures-fichiers' => [
            'driver' => 'local',
            'root' => storage_path('app/procedures/fichiers'),
        ],

        // Fichiers joints des demandes d'intervention (legacy
        // `_demande_intervention_fichier/`). Disque privé et distinct de celui
        // des interventions : chaque modèle porte sa propre collection media,
        // les deux jeux de fichiers du legacy étant physiquement séparés.
        'demandes-interventions-fichiers' => [
            'driver' => 'local',
            'root' => storage_path('app/demandes-interventions/fichiers'),
        ],

        // Fichiers joints des comptes-rendus d'intervention (legacy
        // `_intervention_fichier/`). Même politique : accessibles uniquement par
        // la route de téléchargement, qui repasse par la policy.
        'interventions-fichiers' => [
            'driver' => 'local',
            'root' => storage_path('app/interventions/fichiers'),
        ],
    ],

];
