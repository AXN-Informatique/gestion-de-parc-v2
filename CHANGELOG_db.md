Gestion de parc AXN
===============

30/06/2020
----------
> -- #7734 : Logs des connexions client

CREATE TABLE logs
(
    id INT PRIMARY KEY NOT NULL AUTO_INCREMENT,
    utilisateur_login VARCHAR(100),
    client_id INT,
    client_designation VARCHAR(255),
    adresse_ip VARCHAR(100),
    created_at DATETIME
)

20/05/2020
----------

> -- #6178

CREATE TABLE `t19_objets_compte_rendu` (
	`id_objet_compte_rendu` INT(11) NOT NULL AUTO_INCREMENT,
	`id_client_fk` INT(11) NOT NULL,
	`designation` VARCHAR(255) NOT NULL,
	`t19_actif` TINYINT(1) NOT NULL DEFAULT 1,
	PRIMARY KEY (`id_objet_compte_rendu`)
)
COLLATE='latin1_swedish_ci'
;

ALTER TABLE `t19_objets_compte_rendu`
	ADD UNIQUE INDEX `uq_id_client_fk_designation` (`id_client_fk`, `designation`);
	
ALTER TABLE `t96_intervention`
    ADD COLUMN `id_objet_compte_rendu_fk` INT(11) NULL DEFAULT NULL AFTER `sujet_formation`;
    
    
07/06/2017
----------

> -- correction enregistrement valeur nulle dans la table modele_poste empêchant un affichage correct de la fiche `poste`

ALTER TABLE `t14_poste_modele`
    CHANGE COLUMN `id_marque_fk` `id_marque_fk` INT(11) NOT NULL AFTER `id_poste_modele`,
    CHANGE COLUMN `id_type_poste_fk` `id_type_poste_fk` INT(11) NOT NULL AFTER `id_marque_fk`;

