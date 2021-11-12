-- Gestion de parc AXN
-- LISTE DES VUES (pas d'historique ici, juste la dernière version des vues)
-- ===============

-- ----------
-- v01_postes
-- ----------

DROP VIEW IF EXISTS v01_postes;

CREATE VIEW v01_postes AS

SELECT 
  `poste`.`id_poste` AS `id_poste`
,`t01_client`.`raison_sociale` AS `Client`
,`poste`.`nom_poste` AS `Nom du poste`
, IFNULL (convert(date_format(`poste`.`date_achat`,_utf8'%d/%m/%Y') using utf8),_utf8'') AS `Date d'achat`
, IFNULL ((to_days(curdate()) - to_days(`poste`.`date_achat`)),_utf8'') AS `Ancienneté en jours`
, IFNULL (replace(convert(format(((to_days(curdate()) - to_days(`poste`.`date_achat`)) / (365 / 12)),2) using utf8),_utf8'.',_utf8','),_utf8'') AS `Ancienneté en mois`
, IFNULL (replace(convert(format(((to_days(curdate()) - to_days(`poste`.`date_achat`)) / 365),2) using utf8),_utf8'.',_utf8','),_utf8'') AS `Ancienneté en années`
, IFNULL (`liste_marque`.`libelle`,_latin1'') AS `Marque`
, IFNULL (`liste_type_poste`.`libelle`,_latin1'') AS `Type de poste`
, IFNULL (`t14_poste_modele`.`modele_poste`,_latin1'') AS `Modèle`
, IFNULL (`poste`.`num_serie`,_latin1'') AS `N° série`
, IFNULL (`t17_site`.`nom_site`,_latin1'') AS `Site`
, IFNULL (`t12_service`.`nom_service`,_latin1'') AS `Service`
, IFNULL (`poste`.`duree_garantie`,_utf8'') AS `Garantie` 

FROM `t03_poste` `poste` 
LEFT JOIN `t01_client` ON `t01_client`.`id_client` = `poste`.`id_client_fk`
LEFT JOIN `t17_site` ON `t17_site`.`id_site` = `poste`.`id_site_fk`
LEFT JOIN `t12_service` ON `t12_service`.`id_service` = `poste`.`id_service_fk`
LEFT JOIN `t14_poste_modele` ON `t14_poste_modele`.`id_poste_modele` = `poste`.`id_poste_modele_fk`
LEFT JOIN `t00_liste` `liste_marque` ON `liste_marque`.`id_liste` = `t14_poste_modele`.`id_marque_fk`
LEFT JOIN `t00_liste` `liste_type_poste` ON `liste_type_poste`.`id_liste` = `t14_poste_modele`.`id_type_poste_fk`

WHERE `poste`.`poste_actif` = 1

ORDER BY `t01_client`.`raison_sociale`,`poste`.`date_achat`;

-- ----------
-- v01_postes_36_mois
-- ----------

DROP VIEW IF EXISTS v01_postes_36_mois;

CREATE VIEW v01_postes_36_mois AS

SELECT 
  `poste`.`id_poste` AS `id_poste`
,`t01_client`.`raison_sociale` AS `Client`
,`poste`.`nom_poste` AS `Nom du poste`
, IFNULL (convert(date_format(`poste`.`date_achat`,_utf8'%d/%m/%Y') using utf8),_utf8'') AS `Date d’achat`
, IFNULL ((to_days(curdate()) - to_days(`poste`.`date_achat`)),_utf8'') AS `Ancienneté en jours`
, IFNULL (replace(convert(format(((to_days(curdate()) - to_days(`poste`.`date_achat`)) / (365 / 12)),2) using utf8),_utf8'.',_utf8','),_utf8'') AS `Ancienneté en mois`
, IFNULL (replace(convert(format(((to_days(curdate()) - to_days(`poste`.`date_achat`)) / 365),2) using utf8),_utf8'.',_utf8','),_utf8'') AS `Ancienneté en années`
, IFNULL (`liste_marque`.`libelle`,_latin1'') AS `Marque`
, IFNULL (`liste_type_poste`.`libelle`,_latin1'') AS `Type de poste`
, IFNULL (`t14_poste_modele`.`modele_poste`,_latin1'') AS `Modèle`
, IFNULL (`poste`.`num_serie`,_latin1'') AS `N° série`
, IFNULL (`t17_site`.`nom_site`,_latin1'') AS `Site`
, IFNULL (`t12_service`.`nom_service`,_latin1'') AS `Service`
, IFNULL (`poste`.`duree_garantie`,_utf8'') AS `Garantie` 

FROM `t03_poste` `poste` 
LEFT JOIN `t01_client` ON `t01_client`.`id_client` = `poste`.`id_client_fk`
LEFT JOIN `t17_site` ON `t17_site`.`id_site` = `poste`.`id_site_fk`
LEFT JOIN `t12_service` ON `t12_service`.`id_service` = `poste`.`id_service_fk`
LEFT JOIN `t14_poste_modele` ON `t14_poste_modele`.`id_poste_modele` = `poste`.`id_poste_modele_fk`
LEFT JOIN `t00_liste` `liste_marque` ON `liste_marque`.`id_liste` = `t14_poste_modele`.`id_marque_fk`
LEFT JOIN `t00_liste` `liste_type_poste` ON `liste_type_poste`.`id_liste` = `t14_poste_modele`.`id_type_poste_fk`

WHERE `poste`.`poste_actif` = 1
AND (
    ISNULL(`poste`.`date_achat`) 
    OR 
    `poste`.`date_achat` = _utf8'0000-00-00' 
    OR 
    ( to_days(curdate()) - to_days(`poste`.`date_achat`) ) / (365 / 12) >= 36
)
    
ORDER BY
  `t01_client`.`raison_sociale`
  ,`poste`.`date_achat`;


-- ----------
-- v02_postes_actifs_detailles_PFE
-- ----------

DROP VIEW IF EXISTS v02_postes_actifs_detailles_PFE;

CREATE VIEW v02_postes_actifs_detailles_PFE AS

select `t03_poste`.`frequence_processeur` AS `frequence_processeur`,`t03_poste`.`nom_poste` AS `nom_poste`,`t03_poste`.`taille_disque_dur` AS `taille_disque_dur`,`t03_poste`.`taille_memoire` AS `taille_memoire`,`t03_poste`.`num_serie` AS `num_serie`,`t03_poste`.`date_achat` AS `date_achat`,`t03_poste`.`duree_garantie` AS `duree_garantie`,`t03_poste`.`details` AS `details`,`t02_utilisateur`.`nom` AS `nom`,`t02_utilisateur`.`prenom` AS `prenom`,`t02_utilisateur`.`login_utilisateur` AS `login_utilisateur`,`t02_utilisateur`.`pass_utilisateur` AS `pass_utilisateur`,`t12_service`.`nom_service` AS `nom_service`,`t14_poste_modele`.`modele_poste` AS `modele_poste`,`t08_logiciel`.`nom_logiciel` AS `nom_logiciel`,`t00_09`.`libelle` AS `Marque écran`,`t09`.`modele_ecran` AS `Modèle écran`,`t09`.`taille_ecran` AS `Taille écran` from ((((((((((`t03_poste` left join `t03_02_poste_utilisateur` on((`t03_02_poste_utilisateur`.`id_poste_fk` = `t03_poste`.`id_poste`))) left join `t02_utilisateur` on((`t03_02_poste_utilisateur`.`id_utilisateur_fk` = `t02_utilisateur`.`id_utilisateur`))) left join `t12_service` on((`t03_poste`.`id_service_fk` = `t12_service`.`id_service`))) left join `t14_poste_modele` on((`t14_poste_modele`.`id_poste_modele` = `t03_poste`.`id_poste_modele_fk`))) left join `t03_08_poste_logiciel` on((`t03_08_poste_logiciel`.`id_poste_fk` = `t03_poste`.`id_poste`))) left join `t01_08_client_logiciel` on((`t01_08_client_logiciel`.`id_client_logiciel` = `t03_08_poste_logiciel`.`id_client_logiciel_fk`))) left join `t08_logiciel` on((`t01_08_client_logiciel`.`id_logiciel_fk` = `t08_logiciel`.`id_logiciel`))) left join `t03_09_poste_ecran` `t03_09` on((`t03_poste`.`id_poste` = `t03_09`.`id_poste_fk`))) left join `t09_ecran` `t09` on((`t03_09`.`id_ecran_fk` = `t09`.`id_ecran`))) left join `t00_liste` `t00_09` on((`t09`.`id_marque_ecran_fk` = `t00_09`.`id_liste`))) where ((`t03_poste`.`id_client_fk` = 99) and (`t03_poste`.`poste_actif` = _utf8'1') and ((`t08_logiciel`.`nom_logiciel` like _latin1'%office%') or isnull(`t08_logiciel`.`nom_logiciel`)))