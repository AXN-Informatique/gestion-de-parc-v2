<?php

declare(strict_types=1);

return [
    'tab_label' => 'Apparence',
    'page_title' => 'Apparence',
    'attribute' => '« Thème de l’interface »',
    'card_title' => 'Apparence',
    'card_meta' => 'Propre à votre compte, sans effet sur les autres utilisateurs',
    'legend' => 'Thème de l’interface',
    'hint' => 'Seuls les couleurs, la police et les formes changent : les écrans et les menus restent à la même place. Le thème choisi s’applique dès l’enregistrement.',
    'font' => 'Police : :font',
    'saved' => 'Votre thème d’interface a été enregistré.',
    'themes' => [
        'horizon' => [
            'description' => 'Corporate bleu nuit, doux. Thème par défaut de l’application.',
            'font' => 'Police système',
        ],
        'ardoise' => [
            'description' => 'Graphite neutre et teal sobre, rendu technique et net.',
            'font' => 'Inter',
        ],
        'papier' => [
            'description' => 'Ton chaud de bureau, lecture longue, titres à empattement.',
            'font' => 'Source Sans 3 et Source Serif 4',
        ],
        'nuit' => [
            'description' => 'Thème sombre à faible éblouissement, pour la salle ou la soirée.',
            'font' => 'Inter',
        ],
        'contraste' => [
            'description' => 'Lisibilité maximale, bordures franches.',
            'font' => 'Atkinson Hyperlegible Next',
        ],
        'prune' => [
            'description' => 'Chaleureux et arrondi, accent prune distinct du rouge d’erreur.',
            'font' => 'Source Sans 3',
        ],
    ],
];
