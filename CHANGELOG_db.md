Gestion de parc AXN
===============

04/12/2023
----------

> -- #15534

DROP TABLE `t06_protocole`;


20/11/2023
----------

> -- #15386

DELIMITER //
CREATE TRIGGER before_update_t01_client
BEFORE UPDATE ON t01_client
FOR EACH ROW
BEGIN
IF NEW.app_login IS NOT NULL AND NEW.app_login_adm IS NOT NULL THEN
IF (SELECT COUNT(*) FROM t01_client WHERE app_login_adm = NEW.app_login) > 0 THEN
SIGNAL SQLSTATE '45000'
SET MESSAGE_TEXT = 'La valeur de app_login existe déjà dans app_login_adm.';
END IF;

    IF (SELECT COUNT(*) FROM t01_client WHERE app_login = NEW.app_login_adm) > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La valeur de app_login_adm existe déjà dans app_login.';
    END IF;

END IF;
END;
//
DELIMITER ;


14/11/2023
----------

> -- #15301

ALTER TABLE t90_contrat_maintenance
    ADD COLUMN excedent_facturable TINYINT NOT NULL DEFAULT 1;

UPDATE t90_contrat_maintenance AS cm
JOIN t00_liste AS tl ON cm.id_type_fk = tl.id_liste
SET excedent_facturable = 0
WHERE tl.libelle IN ('PACK ARTISAN', 'TELECOM', 'PACK MAIRIE', 'PACK VISIBILITE')
OR id_client_fk = 156;


10/08/2021 
----------

> -- #10144 (OK, fait sur la bdd de production parc)

ALTER TABLE `t14_poste_modele`
    ADD UNIQUE INDEX `marque_type_modele` (`id_marque_fk`, `id_type_poste_fk`, `modele_poste`);


03/06/2021
----------

> -- #9334

ALTER TABLE `t03_poste`
ADD COLUMN `fiche_complete` ENUM('1','0') NULL DEFAULT NULL AFTER `cause_absence`;

CREATE TABLE type_poste_avec_ecran
(
id INT PRIMARY KEY NOT NULL AUTO_INCREMENT,
id_type_poste_fk INT NOT NULL
)

INSERT INTO type_poste_avec_ecran (id, id_type_poste_fk)
VALUES (1, 40), (2, 58), (3, 158), (4, 163), (5, 284), (6, 290), (7, 424), (8, 499);

> -- #9333

CREATE TABLE elements_telecom
(
    id_element_telecom INT PRIMARY KEY NOT NULL AUTO_INCREMENT,
    id_client_fk INT NULL,
    libelle_element VARCHAR(255),
    element_telecom_actif INT
)

ALTER TABLE `t95_demande_intervention`
ADD COLUMN `id_element_telecom_fk` INT(11) NULL DEFAULT NULL AFTER `id_element_reseau_fk`;

23/10/2020
----------

> -- #8530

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

30/06/2020
----------
> -- #7734 : Logs des connexions client

CREATE TABLE logs
(
    id INT PRIMARY KEY NOT NULL AUTO_INCREMENT,
    utilisateur_login VARCHAR(100),
    client_id INT,
    client_designation VARCHAR(255),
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

