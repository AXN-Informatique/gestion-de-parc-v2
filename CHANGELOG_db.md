Gestion de parc AXN
===============

23/10/2020
----------

> -- suite suppression bloc immobilisation, ajout champ commentaire dans les imprimantes et initialisation par le commentaire immobilisation imprimante

ALTER TABLE `t10_imprimante`
    ADD COLUMN `commentaires` TEXT NULL DEFAULT NULL AFTER `num_serie`;

> -- par sécurité, renommage du champ commentaires dans immobilisation, car si nous remettons ce champ, les deux champs sont confondus dans le formulaire

ALTER TABLE `t18_immobilisations`
    CHANGE COLUMN `commentaires` `commentaires_immo` TEXT NULL AFTER `num_immo_comptable`;

> -- récupération du commentaire saisi par les techniciens dans la partie immobilisations

UPDATE t10_imprimante
    SET commentaires =
    (
        SELECT commentaires_immo
        FROM t18_immobilisations
        WHERE id_type_element_fk = 215 -- TYPE_IMMO_IMPRIMANTE
        AND id_element_fk = id_imprimante
    );

> -- idem pour les logiciels client : ajout commentaires 

ALTER TABLE `t01_08_client_logiciel`
    ADD COLUMN `commentaires` TEXT NULL DEFAULT NULL AFTER `nb_licence_poste`;

UPDATE t01_08_client_logiciel
    SET commentaires =
    (
        SELECT commentaires_immo
        FROM t18_immobilisations
        WHERE id_type_element_fk = 217 -- TYPE_IMMO_LOGICIEL
        AND id_element_fk = id_client_logiciel
    );    

07/06/2017
----------

> -- correction enregistrement valeur nulle dans la table modele_poste empêchant un affichage correct de la fiche `poste`

ALTER TABLE `t14_poste_modele`
    CHANGE COLUMN `id_marque_fk` `id_marque_fk` INT(11) NOT NULL AFTER `id_poste_modele`,
    CHANGE COLUMN `id_type_poste_fk` `id_type_poste_fk` INT(11) NOT NULL AFTER `id_marque_fk`;

