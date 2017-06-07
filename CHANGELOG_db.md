Gestion de parc AXN
===============
07/06/2017
----------

> -- correction enregistrement valeur nulle dans la table modele_poste empêchant un affichage correct de la fiche `poste`

ALTER TABLE `t14_poste_modele`
    CHANGE COLUMN `id_marque_fk` `id_marque_fk` INT(11) NOT NULL AFTER `id_poste_modele`,
    CHANGE COLUMN `id_type_poste_fk` `id_type_poste_fk` INT(11) NOT NULL AFTER `id_marque_fk`;

