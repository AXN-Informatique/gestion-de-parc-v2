<?php

/**
 * Cette variable permet l'accès pour les utilisateurs à certaines routes.
 * Les routes qui ne sont pas indiquées ne sont accessibles qu'au Super-Administrateur.
 */
$permissions = array(
    'index'         => 4,
    ''              => 4,
    'clt_tache'     => 4,
    'procedure'     => 4,
    'tache_lst'     => 3,
    'clt_poste_lst' => 3
);

$roles = array(
    'Super-Administrateur' => 1,
    'Administrateur-Utilisateur-Client' => 2,
    'Administrateur-Client' => 3,
    'Utilisateur-Client' => 4
);