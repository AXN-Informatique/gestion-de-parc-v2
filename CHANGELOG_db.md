Gestion de parc AXN
===============

2.0.11
----------

> -- #18280

ALTER TABLE `t01_client`
ADD COLUMN `code_prospect` VARCHAR(255) NULL AFTER `id_client`;

> -- #18281

DROP VIEW IF EXISTS v90_client_contrats_en_cours ;
CREATE VIEW v90_client_contrats_en_cours AS
SELECT
t90.id_client_fk AS client_id
, GROUP_CONCAT(t90.num_cm ORDER BY t90.date_debut, t90.date_fin, t90.id_cm  SEPARATOR ' | ') AS contrats_en_cours
, GROUP_CONCAT(t90.intitule ORDER BY t90.date_debut, t90.date_fin, t90.id_cm  SEPARATOR ' | ') AS `contrats_en_cours_intitule`
, MIN(t90.date_debut) AS `contrats_en_cours_min_date_debut`
, MAX(t90.date_fin) AS `contrats_en_cours_max_date_fin`

FROM t90_contrat_maintenance t90

WHERE
date_format(NOW(), '%Y-%m-%d') between t90.date_debut AND t90.date_fin
GROUP BY t90.id_client_fk
ORDER BY t90.id_client_fk;

2.0.10
----------

> -- #18279

ALTER TABLE t04_processeur
ADD COLUMN compatible_windows_11 BOOLEAN DEFAULT FALSE;

2.0.9
----------

> -- #17170

ALTER TABLE t02_utilisateur MODIFY pass_utilisateur VARCHAR(250);
ALTER TABLE t01_client 
    MODIFY app_password VARCHAR(250)
    ,MODIFY app_password_adm VARCHAR(250)
;
UPDATE t01_client SET app_login = "systemeAXNsys1", app_login_adm = "systemeAXNsys2" WHERE id_client = 156;

2.0.7
----------
> -- #16677

Réexécution des vues selon fichier CHANGELOG_db_view.md

2.0.4
----------

> -- #15388

DROP TABLE `t18_immobilisations`;

2.0.3
----------

> -- #15382

DROP TABLE `t99_tache`;

2.0.1
----------

> -- #15384

ALTER TABLE `t90_contrat_maintenance`
DROP COLUMN `id_site_cm_fk`;


> -- #15534

DROP TABLE `t06_protocole`;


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

> -- #15301

ALTER TABLE t90_contrat_maintenance
    ADD COLUMN excedent_facturable TINYINT NOT NULL DEFAULT 1;

UPDATE t90_contrat_maintenance AS cm
JOIN t00_liste AS tl ON cm.id_type_fk = tl.id_liste
SET excedent_facturable = 0
WHERE tl.libelle IN ('PACK ARTISAN', 'TELECOM', 'PACK MAIRIE', 'PACK VISIBILITE')
OR id_client_fk = 156;


2.0.0 du 04/12/2023
----------

  -- #15381 changement en InnoDb

ALTER TABLE `parametres` ENGINE InnoDB;
ALTER TABLE `t00_liste` ENGINE InnoDB;
ALTER TABLE `t01_08_client_logiciel` ENGINE InnoDB;
ALTER TABLE `t01_client` ENGINE InnoDB;
ALTER TABLE `t02_utilisateur` ENGINE InnoDB;
ALTER TABLE `t03_02_poste_utilisateur` ENGINE InnoDB;
ALTER TABLE `t03_05_poste_carte` ENGINE InnoDB;
ALTER TABLE `t03_06_poste_protocole` ENGINE InnoDB;
ALTER TABLE `t03_08_poste_logiciel` ENGINE InnoDB;
ALTER TABLE `t03_09_poste_ecran` ENGINE InnoDB;
ALTER TABLE `t03_10_poste_imprimante` ENGINE InnoDB;
ALTER TABLE `t03_13_poste_peripherique` ENGINE InnoDB;
ALTER TABLE `t03_poste` ENGINE InnoDB;
ALTER TABLE `t04_processeur` ENGINE InnoDB;
ALTER TABLE `t05_carte` ENGINE InnoDB;
ALTER TABLE `t06_protocole` ENGINE InnoDB;
ALTER TABLE `t08_logiciel` ENGINE InnoDB;
ALTER TABLE `t09_ecran` ENGINE InnoDB;
ALTER TABLE `t10_imprimante` ENGINE InnoDB;
ALTER TABLE `t11_imprimante_modele` ENGINE InnoDB;
ALTER TABLE `t12_service` ENGINE InnoDB;
ALTER TABLE `t13_peripherique` ENGINE InnoDB;
ALTER TABLE `t14_poste_modele` ENGINE InnoDB;
ALTER TABLE `t15_element_reseau` ENGINE InnoDB;
ALTER TABLE `t16_01_fichiers_joints` ENGINE InnoDB;
ALTER TABLE `t16_procedure` ENGINE InnoDB;
ALTER TABLE `t17_site` ENGINE InnoDB;
ALTER TABLE `t18_immobilisations` ENGINE InnoDB;
ALTER TABLE `t90_17_site_cm` ENGINE InnoDB;
ALTER TABLE `t90_contrat_maintenance` ENGINE InnoDB;
ALTER TABLE `t91_historique_solde_cm` ENGINE InnoDB;
ALTER TABLE `t95_01_fichiers_joints` ENGINE InnoDB;
ALTER TABLE `t95_demande_intervention` ENGINE InnoDB;
ALTER TABLE `t96_01_fichiers_joints` ENGINE InnoDB;
ALTER TABLE `t96_intervention` ENGINE InnoDB;
ALTER TABLE `t97_intervenant_tache` ENGINE InnoDB;
ALTER TABLE `t98_intervenant` ENGINE InnoDB;
ALTER TABLE `t99_tache` ENGINE InnoDB;

  -- Ajout des clés étrangères et champs NULLABLE
-- t97_intervenant_tache
DELETE 
FROM t97_intervenant_tache
WHERE id_intervention_fk NOT IN (SELECT id_intervention FROM t96_intervention);

ALTER TABLE `t97_intervenant_tache`
    ADD CONSTRAINT `t97_id_intervenant_fk` FOREIGN KEY (`id_intervenant_fk`) REFERENCES `t98_intervenant` (`id_intervenant`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t97_id_intervention_fk` FOREIGN KEY (`id_intervention_fk`) REFERENCES `t96_intervention` (`id_intervention`) ON UPDATE CASCADE ON DELETE CASCADE;

-- type_poste_avec_ecran
ALTER TABLE `type_poste_avec_ecran`
    ADD CONSTRAINT `type_poste_avec_ecran_id_type_poste_fk` FOREIGN KEY (`id_type_poste_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t96_intervention
UPDATE t96_intervention
SET id_client_logiciel_fk = NULL
WHERE id_client_logiciel_fk NOT IN (SELECT id_client_logiciel FROM t01_08_client_logiciel);

UPDATE  t96_intervention
SET id_cm_fk = NULL
WHERE id_cm_fk NOT IN (SELECT id_cm FROM t90_contrat_maintenance);

ALTER TABLE `t96_intervention`
    ADD CONSTRAINT `t96_id_demande_tache_fk` FOREIGN KEY (`id_demande_tache_fk`) REFERENCES `t95_demande_intervention` (`id_demande_tache`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t96_id_client_logiciel_fk` FOREIGN KEY (`id_client_logiciel_fk`) REFERENCES `t01_08_client_logiciel` (`id_client_logiciel`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t96_id_objet_compte_rendu_fk` FOREIGN KEY (`id_objet_compte_rendu_fk`) REFERENCES `t19_objets_compte_rendu` (`id_objet_compte_rendu`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t96_id_site_fk` FOREIGN KEY (`id_site_fk`) REFERENCES `t90_17_site_cm` (`id_site_fk`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t96_id_cm_fk` FOREIGN KEY (`id_cm_fk`) REFERENCES `t90_contrat_maintenance` (`id_cm`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t96_01_fichiers_joints
DELETE 
FROM t96_01_fichiers_joints
WHERE id_intervention_fk NOT IN (SELECT id_intervention FROM t96_intervention);

UPDATE t96_01_fichiers_joints
SET id_intervenant_fk_createur = NULL
WHERE id_intervenant_fk_createur NOT IN (SELECT id_intervenant FROM t98_intervenant);

ALTER TABLE `t96_01_fichiers_joints`
    ADD CONSTRAINT `t96_01_id_intervention_fk` FOREIGN KEY (`id_intervention_fk`) REFERENCES `t96_intervention` (`id_intervention`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t96_01_id_intervenant_fk_createur` FOREIGN KEY (`id_intervenant_fk_createur`) REFERENCES `t98_intervenant` (`id_intervenant`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t96_01_id_intervenant_fk_modificateur` FOREIGN KEY (`id_intervenant_fk_modificateur`) REFERENCES `t98_intervenant` (`id_intervenant`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t95_demande_intervention
DELETE 
FROM t95_demande_intervention
WHERE id_client_fk NOT IN (SELECT id_client FROM t01_client);

ALTER TABLE `t95_demande_intervention`
    ADD CONSTRAINT `t95_id_client_fk` FOREIGN KEY (`id_client_fk`) REFERENCES `t01_client` (`id_client`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t95_id_poste_fk` FOREIGN KEY (`id_poste_fk`) REFERENCES `t03_poste` (`id_poste`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t95_id_imprimante_fk` FOREIGN KEY (`id_imprimante_fk`) REFERENCES `t10_imprimante` (`id_imprimante`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t95_id_element_reseau_fk` FOREIGN KEY (`id_element_reseau_fk`) REFERENCES `t15_element_reseau` (`id_element_reseau`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t95_id_element_telecom_fk` FOREIGN KEY (`id_element_telecom_fk`) REFERENCES `elements_telecom` (`id_element_telecom`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t95_id_service_fk` FOREIGN KEY (`id_service_fk`) REFERENCES `t12_service` (`id_service`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t95_id_etat_fk` FOREIGN KEY (`id_etat_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t95_01_fichiers_joints
-- Attention : tester l'ajout de pièce jointe en tant que client dans la demande (actuellement enregistre 0 en créateur_fk)
-- Correction dans clt_tache_fichier_pop.php
UPDATE t95_01_fichiers_joints
SET id_intervenant_fk_createur = NULL
WHERE id_intervenant_fk_createur NOT IN (SELECT id_intervenant FROM t98_intervenant);

ALTER TABLE `t95_01_fichiers_joints`
    ADD CONSTRAINT `t95_01_id_demande_tache_fk` FOREIGN KEY (`id_demande_tache_fk`) REFERENCES `t95_demande_intervention` (`id_demande_tache`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t95_01_id_intervenant_fk_createur` FOREIGN KEY (`id_intervenant_fk_createur`) REFERENCES `t98_intervenant` (`id_intervenant`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t95_01_id_intervenant_fk_modificateur` FOREIGN KEY (`id_intervenant_fk_modificateur`) REFERENCES `t98_intervenant` (`id_intervenant`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t91_historique_solde_cm
DELETE
FROM t91_historique_solde_cm
WHERE id_cm_fk NOT IN (SELECT id_cm FROM t90_contrat_maintenance);

ALTER TABLE `t91_historique_solde_cm`
    ADD CONSTRAINT `t91_id_cm_fk` FOREIGN KEY (`id_cm_fk`) REFERENCES `t90_contrat_maintenance` (`id_cm`) ON UPDATE CASCADE ON DELETE CASCADE;

--  t90_contrat_maintenance

DELETE 
FROM t90_contrat_maintenance
WHERE date_debut = '0000-00-00';

UPDATE t90_contrat_maintenance
SET id_type_fk = (SELECT id_liste FROM t00_liste WHERE famille = 'type_contrat_maintenance' AND libelle = 'AGIR')
WHERE id_cm IN (155, 245);

UPDATE t90_contrat_maintenance
SET id_type_fk = (SELECT id_liste FROM t00_liste WHERE famille = 'type_contrat_maintenance' AND libelle = 'Global')
WHERE id_cm IN (491);

UPDATE t90_contrat_maintenance
SET id_type_fk = (SELECT id_liste FROM t00_liste WHERE famille = 'type_contrat_maintenance' AND libelle = 'TELECOM')
WHERE intitule LIKE ('%TELECOM%') AND id_type_fk = 0;

-- Normalement, y'en a plus à 0 !
UPDATE t90_contrat_maintenance
SET id_type_fk = NULL
WHERE id_type_fk NOT IN (SELECT id_liste FROM t00_liste WHERE famille = 'type_contrat_maintenance');

-- Ajout de champ NON NULLABLE
ALTER TABLE `t90_contrat_maintenance`
    CHANGE COLUMN `id_type_fk` `id_type_fk` INT(11) NOT NULL AFTER `date_fin`;
ALTER TABLE `t90_contrat_maintenance`
    CHANGE COLUMN `id_client_fk` `id_client_fk` INT(11) NOT NULL AFTER `id_cm`,
    CHANGE COLUMN `num_cm` `num_cm` VARCHAR(20) NOT NULL COLLATE 'latin1_swedish_ci' AFTER `id_client_fk`,
    CHANGE COLUMN `date_debut` `date_debut` DATE NOT NULL AFTER `intitule`,
    CHANGE COLUMN `duree` `duree` INT(11) NOT NULL AFTER `date_debut`,
    CHANGE COLUMN `date_fin` `date_fin` DATE NOT NULL AFTER `duree`,
    CHANGE COLUMN `id_etat_fk` `id_etat_fk` INT(11) NOT NULL AFTER `id_type_fk`,
    DROP FOREIGN KEY `t90_id_client_fk`,
    DROP FOREIGN KEY `t90_id_etat_fk`,
    DROP FOREIGN KEY `t90_id_type_fk`;

ALTER TABLE `t90_contrat_maintenance`
    ADD CONSTRAINT `t90_id_client_fk` FOREIGN KEY (`id_client_fk`) REFERENCES `t01_client` (`id_client`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t90_id_type_fk` FOREIGN KEY (`id_type_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t90_id_etat_fk` FOREIGN KEY (`id_etat_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t90_17_site_cm

SET FOREIGN_KEY_CHECKS = 0;

DELETE
FROM t90_17_site_cm
WHERE id_site_fk = 0;

DELETE 
FROM t90_17_site_cm
WHERE id_site_fk NOT IN (SELECT id_site FROM t17_site);

DELETE 
FROM t90_17_site_cm
WHERE id_cm_fk NOT IN (SELECT id_cm FROM t90_contrat_maintenance);

SET FOREIGN_KEY_CHECKS = 1;

ALTER TABLE `t90_17_site_cm`
    CHANGE COLUMN `id_site_fk` `id_site_fk` INT(11) NOT NULL FIRST,
    CHANGE COLUMN `id_cm_fk` `id_cm_fk` INT(11) NOT NULL AFTER `id_site_fk`;

ALTER TABLE `t90_17_site_cm`
    ADD CONSTRAINT `t90_17_id_site_fk` FOREIGN KEY (`id_site_fk`) REFERENCES `t17_site` (`id_site`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t90_17_id_cm_fk` FOREIGN KEY (`id_cm_fk`) REFERENCES `t90_contrat_maintenance` (`id_cm`) ON UPDATE CASCADE ON DELETE CASCADE;

-- t19_objets_compte_rendu

ALTER TABLE `t19_objets_compte_rendu`
    ADD CONSTRAINT `t19_id_client_fk` FOREIGN KEY (`id_client_fk`) REFERENCES `t01_client` (`id_client`) ON UPDATE CASCADE ON DELETE CASCADE;

-- t18_immobilisations (nous avons supprimé les blocs immo des écrans)

ALTER TABLE `t18_immobilisations`
    ADD CONSTRAINT `t18_id_type_element_fk` FOREIGN KEY (`id_type_element_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t17_site

SET FOREIGN_KEY_CHECKS = 0;
DELETE
FROM t17_site
WHERE id_client_fk NOT IN (SELECT id_client FROM t01_client);
SET FOREIGN_KEY_CHECKS = 1;

ALTER TABLE `t17_site`
    ADD CONSTRAINT `t17_id_client_fk` FOREIGN KEY (`id_client_fk`) REFERENCES `t01_client` (`id_client`) ON UPDATE CASCADE ON DELETE CASCADE;

-- t16_procedure

ALTER TABLE `t16_procedure`
    ADD CONSTRAINT `t16_id_client_fk` FOREIGN KEY (`id_client_fk`) REFERENCES `t01_client` (`id_client`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t16_id_intervenant_fk_createur` FOREIGN KEY (`id_intervenant_fk_createur`) REFERENCES `t98_intervenant` (`id_intervenant`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t16_id_intervenant_fk_modificateur` FOREIGN KEY (`id_intervenant_fk_modificateur`) REFERENCES `t98_intervenant` (`id_intervenant`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t16_01_fichiers_joints

DELETE
FROM t16_01_fichiers_joints
WHERE id_procedure_fk NOT IN (SELECT id_procedure FROM t16_procedure);

ALTER TABLE `t16_01_fichiers_joints`
    ADD CONSTRAINT `t16_01_id_procedure_fk` FOREIGN KEY (`id_procedure_fk`) REFERENCES `t16_procedure` (`id_procedure`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t16_01_id_intervenant_fk_createur` FOREIGN KEY (`id_intervenant_fk_createur`) REFERENCES `t98_intervenant` (`id_intervenant`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t16_01_id_intervenant_fk_modificateur` FOREIGN KEY (`id_intervenant_fk_modificateur`) REFERENCES `t98_intervenant` (`id_intervenant`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t15_element_reseau

ALTER TABLE `t15_element_reseau`
    ADD CONSTRAINT `t15_id_client_fk` FOREIGN KEY (`id_client_fk`) REFERENCES `t01_client` (`id_client`) ON UPDATE CASCADE ON DELETE CASCADE;

-- `t14_poste_modele`

DELETE FROM `t14_poste_modele` WHERE id_poste_modele = 526; -- car existe déjà 11+40+Optiplex 3040 sous l'id 484
    
ALTER TABLE `t14_poste_modele`
    ADD CONSTRAINT `t14_id_marque_fk` FOREIGN KEY (`id_marque_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t14_id_type_poste_fk` FOREIGN KEY (`id_type_poste_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t13_peripherique

ALTER TABLE `t13_peripherique`
    ADD CONSTRAINT `t13_id_type_peripherique_fk` FOREIGN KEY (`id_type_peripherique_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t13_id_marque_peripherique_fk` FOREIGN KEY (`id_marque_peripherique_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t12_service

ALTER TABLE `t12_service`
    ADD CONSTRAINT `t12_id_client_fk` FOREIGN KEY (`id_client_fk`) REFERENCES `t01_client` (`id_client`) ON UPDATE CASCADE ON DELETE CASCADE;

-- t11_imprimante_modele

ALTER TABLE `t11_imprimante_modele`
    ADD CONSTRAINT `t11_id_marque_imprimante_fk` FOREIGN KEY (`id_marque_imprimante_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t11_id_technologie_imprimante_fk` FOREIGN KEY (`id_technologie_imprimante_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t10_imprimante

UPDATE t10_imprimante SET id_client_fk = 3 WHERE id_client_fk = 0 and id_imprimante = 466; -- car poste associé est au client 3
DELETE FROM t10_imprimante WHERE id_client_fk = 0;

ALTER TABLE `t10_imprimante`
    ADD CONSTRAINT `t10_id_imprimante_modele_fk` FOREIGN KEY (`id_imprimante_modele_fk`) REFERENCES `t11_imprimante_modele` (`id_imprimante_modele`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t10_id_client_fk` FOREIGN KEY (`id_client_fk`) REFERENCES `t01_client` (`id_client`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t10_id_site_fk` FOREIGN KEY (`id_site_fk`) REFERENCES `t17_site` (`id_site`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t09_ecran

ALTER TABLE `t09_ecran`
    ADD CONSTRAINT `t09_id_marque_ecran_fk` FOREIGN KEY (`id_marque_ecran_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t08_logiciel

ALTER TABLE `t08_logiciel`
    ADD CONSTRAINT `t08_id_editeur_fk` FOREIGN KEY (`id_editeur_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t03_poste

DELETE FROM t03_poste WHERE id_client_fk = 0;
UPDATE t03_poste SET id_poste_modele_fk = 484 WHERE id_poste_modele_fk = 526;

ALTER TABLE `t03_poste`
    ADD CONSTRAINT `t03_id_client_fk` FOREIGN KEY (`id_client_fk`) REFERENCES `t01_client` (`id_client`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t03_id_site_fk` FOREIGN KEY (`id_site_fk`) REFERENCES `t17_site` (`id_site`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t03_id_processeur_fk` FOREIGN KEY (`id_processeur_fk`) REFERENCES `t04_processeur` (`id_processeur`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t03_id_type_memoire_fk` FOREIGN KEY (`id_type_memoire_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t03_id_os_fk` FOREIGN KEY (`id_os_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t03_id_service_fk` FOREIGN KEY (`id_service_fk`) REFERENCES `t12_service` (`id_service`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t03_id_poste_modele_fk` FOREIGN KEY (`id_poste_modele_fk`) REFERENCES `t14_poste_modele` (`id_poste_modele`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t03_13_poste_peripherique

ALTER TABLE `t03_13_poste_peripherique`
    ADD CONSTRAINT `t03_13_id_poste_fk` FOREIGN KEY (`id_poste_fk`) REFERENCES `t03_poste` (`id_poste`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t03_13_id_peripherique_fk` FOREIGN KEY (`id_peripherique_fk`) REFERENCES `t13_peripherique` (`id_peripherique`) ON UPDATE CASCADE ON DELETE CASCADE;

-- t03_10_poste_imprimante

ALTER TABLE `t03_10_poste_imprimante`
    ADD CONSTRAINT `t03_10_id_poste_fk` FOREIGN KEY (`id_poste_fk`) REFERENCES `t03_poste` (`id_poste`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t03_10_id_imprimante_fk` FOREIGN KEY (`id_imprimante_fk`) REFERENCES `t10_imprimante` (`id_imprimante`) ON UPDATE CASCADE ON DELETE CASCADE;

-- t03_09_poste_ecran

ALTER TABLE `t03_09_poste_ecran`
    ADD CONSTRAINT `t03_09_id_poste_fk` FOREIGN KEY (`id_poste_fk`) REFERENCES `t03_poste` (`id_poste`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t03_09_id_ecran_fk` FOREIGN KEY (`id_ecran_fk`) REFERENCES `t09_ecran` (`id_ecran`) ON UPDATE CASCADE ON DELETE CASCADE;

-- t03_08_poste_logiciel

DELETE FROM t03_08_poste_logiciel WHERE id_poste_fk = 971; -- poste qui n'existe pas dans t03 (était sur FRMDBSPARE6-NB chez ICOPAL)

ALTER TABLE `t03_08_poste_logiciel`
    ADD CONSTRAINT `t03_08_id_poste_fk` FOREIGN KEY (`id_poste_fk`) REFERENCES `t03_poste` (`id_poste`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t03_08_id_client_logiciel_fk` FOREIGN KEY (`id_client_logiciel_fk`) REFERENCES `t01_08_client_logiciel` (`id_client_logiciel`) ON UPDATE CASCADE ON DELETE CASCADE;

-- t03_06_poste_protocole

DELETE FROM t03_06_poste_protocole WHERE id_poste_fk = 971; -- poste qui n'existe pas dans t03 (était sur FRMDBSPARE6-NB chez ICOPAL)

ALTER TABLE `t03_06_poste_protocole`
    ADD CONSTRAINT `t03_06_id_poste_fk` FOREIGN KEY (`id_poste_fk`) REFERENCES `t03_poste` (`id_poste`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t03_06_id_protocole_fk` FOREIGN KEY (`id_protocole_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t03_05_poste_carte

ALTER TABLE `t03_05_poste_carte`
    ADD CONSTRAINT `t03_05_id_poste_fk` FOREIGN KEY (`id_poste_fk`) REFERENCES `t03_poste` (`id_poste`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t03_05_id_carte_fk` FOREIGN KEY (`id_carte_fk`) REFERENCES `t05_carte` (`id_carte`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t03_02_poste_utilisateur

DELETE FROM t03_02_poste_utilisateur
    WHERE id_utilisateur_fk NOT IN (SELECT id_utilisateur FROM t02_utilisateur);

ALTER TABLE `t03_02_poste_utilisateur`
    ADD CONSTRAINT `t03_02_id_poste_fk` FOREIGN KEY (`id_poste_fk`) REFERENCES `t03_poste` (`id_poste`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t03_02_id_utilisateur_fk` FOREIGN KEY (`id_utilisateur_fk`) REFERENCES `t02_utilisateur` (`id_utilisateur`) ON UPDATE CASCADE ON DELETE CASCADE;

-- t02_utilisateur

DELETE FROM `t02_utilisateur` WHERE id_client_fk NOT IN (SELECT id_client FROM t01_client); -- 2 utilisateurs, vérifié : ils ont été recréés

ALTER TABLE `t02_utilisateur`
    ADD CONSTRAINT `t02_id_client_fk` FOREIGN KEY (`id_client_fk`) REFERENCES `t01_client` (`id_client`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t02_id_service_fk` FOREIGN KEY (`id_service_fk`) REFERENCES `t12_service` (`id_service`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t01_client

ALTER TABLE `t01_client`
    ADD CONSTRAINT `t01_id_tech_validation` FOREIGN KEY (`id_tech_validation`) REFERENCES `t98_intervenant` (`id_intervenant`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- t01_08_client_logiciel

ALTER TABLE `t01_08_client_logiciel`
    ADD CONSTRAINT `t01_08_id_client_fk` FOREIGN KEY (`id_client_fk`) REFERENCES `t01_client` (`id_client`) ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT `t01_08_id_logiciel_fk` FOREIGN KEY (`id_logiciel_fk`) REFERENCES `t08_logiciel` (`id_logiciel`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT `t01_08_id_type_licence_fk` FOREIGN KEY (`id_type_licence_fk`) REFERENCES `t00_liste` (`id_liste`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- elements_telecom

ALTER TABLE `elements_telecom`
    ADD CONSTRAINT `elements_telecom_id_client_fk` FOREIGN KEY (`id_client_fk`) REFERENCES `t01_client` (`id_client`) ON UPDATE CASCADE ON DELETE CASCADE;

  -- #15536
ALTER TABLE `t96_intervention`
    CHANGE COLUMN `destinataires_mail` `destinataires_mail` TEXT NOT NULL COLLATE 'latin1_swedish_ci' AFTER `date_mail`,
    CHANGE COLUMN `id_site_fk` `id_site_fk` INT(11) NULL DEFAULT NULL AFTER `destinataires_mail`;
  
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

