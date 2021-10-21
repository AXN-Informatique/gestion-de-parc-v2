-- Gestion de parc AXN
-- LISTE DES VUES (pas d'historique ici, juste la dernière version des vues)
-- ===============

-- ----------
-- v01_postes
-- ----------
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