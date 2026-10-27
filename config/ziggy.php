<?php

/**
 * Liste des noms de route de l'application exportées et utilisable par ziggy.
 * Pour qu'une route fonctionne côté JS via ziggy elle doit être définie dans ce tableau.
 *
 * Pourquoi ? Car sinon TOUTES les routes de l'application sont générées,
 * chargées et visibles dans le code source des pages.
 *
 * Ce qui est une mauvaise pratique pour deux raisons :
 *   - la liste de routes dans le javascript est inutilement longue et lourde (nous n'en utilisons en fait que quelques-unes)
 *   - cela expose publiquement toutes les routes, ce qui est une potentielle faille de sécurité en donnant des pistes "de porte d'entrée"
 */

return [
    'only' => [

    ],
];
