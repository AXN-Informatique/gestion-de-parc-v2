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
    (`poste`.`date_achat` IS NULL OR YEAR(`poste`.`date_achat`) = 0) 
    OR 
    ( to_days(curdate()) - to_days(`poste`.`date_achat`) ) / (365 / 12) >= 36
)
    
ORDER BY
  `t01_client`.`raison_sociale`
  ,`poste`.`date_achat`;


-- ----------
-- v02_postes_actifs_detailles_PFE (obsolète)
-- ----------

DROP VIEW IF EXISTS v02_postes_actifs_detailles_PFE;

-- ----------------------------
-- ----------------------------

-- ----------
-- v03_intervention_hors_cm
-- #9001
-- Liste des compte-rendu où aucun CM n'est associé, utilisée dans Savane
-- ----------

DROP VIEW IF EXISTS v03_intervention_hors_cm;

CREATE VIEW v03_intervention_hors_cm AS

SELECT 
    YEAR(`t96`.`date_realisation`) AS `annee`
    ,`t01`.`raison_sociale` AS `client`
    ,`t01`.`id_client` AS `id_client`
    ,`t96`.`date_realisation` AS `date_realisation`
    , CONCAT('FI ',`t95`.`num_tache_client`,'-',`t96`.`num_intervention_demande`) AS `no_fiche`
    ,`t95`.`titre` AS `titre`
    ,`t96`.`temps_intervention` AS `temps_intervention`
    ,`t96`.`commentaire_axn` AS `commentaire_axn`
    ,(
        SELECT GROUP_CONCAT(`t98`.`prenom`,' ',`t98`.`nom`
        ORDER BY `t98`.`prenom` ASC,`t98`.`nom` ASC SEPARATOR ' | ')
        FROM (`t98_intervenant` `t98`
        JOIN `t97_intervenant_tache` `t97` ON((`t97`.`id_intervenant_fk` = `t98`.`id_intervenant`)))
        WHERE (`t97`.`id_intervention_fk` = `t96`.`id_intervention`)
    ) AS `intervenants`
    ,`t95`.`id_demande_tache` AS `id_demande_tache`
    ,`t96`.`id_intervention` AS `id_intervention`
    , CONCAT('/index.php?connect_client=',`t01`.`id_client`) AS `connexion_client_gp`
    , CONCAT('/clt_tache.php?id_demande_tache=',`t95`.`id_demande_tache`,'&id_intervention=',`t96`.`id_intervention`) AS `lien_fiche_gp`

FROM 
    ((`t95_demande_intervention` `t95`
    JOIN `t96_intervention` `t96` ON((`t96`.`id_demande_tache_fk` = `t95`.`id_demande_tache`)))
    JOIN `t01_client` `t01` ON((`t01`.`id_client` = `t95`.`id_client_fk`)))

WHERE 
    (
        `t96`.`id_cm_fk` IS NULL -- cas "hors cm" dans le compte-rendu
        AND 
        `t95`.`id_client_fk` NOT in (66,156,1,188) -- hors client 66 CLIENT HORS CM, 156 AXN SYSTEME, 1 AXN, 188 Z PRET AXN
        AND 
        `t96`.`date_realisation` >= '2023-01-01'
    )
    OR
    (
        `t95`.`id_client_fk` NOT in (66,156,1,188) -- hors client 66 CLIENT HORS CM, 156 AXN SYSTEME, 1 AXN, 188 Z PRET AXN
        AND 
        (`t96`.`date_realisation` IS NULL OR year(`t96`.`date_realisation`) <= 1900) -- cas date non saisie dans le compte-rendu
        AND 
        (`t96`.`temps_intervention` + `t96`.`temps_trajet` <> 0)
    )

ORDER BY 
    YEAR(`t96`.`date_realisation`) DESC
    ,`t01`.`raison_sociale`
    ,`t96`.`date_realisation`;


-- ----------
-- v04_intervention_anomalie_cm
-- #9001
-- Liste des compte-rendu où le CM est erroné (mauvais client ou hors période) utilisée dans Savane
-- ----------

DROP VIEW IF EXISTS v04_intervention_anomalie_cm;

CREATE VIEW v04_intervention_anomalie_cm AS

SELECT
    if((`t01`.`id_client` <> `t90`.`id_client_fk`),'CM d’un autre client','') AS `anomalie_1`
    ,if((`t96`.`date_realisation` NOT BETWEEN `t90`.`date_debut` AND `t90`.`date_fin`),'CM hors période','') AS `anomalie_2`
    , YEAR(`t96`.`date_realisation`) AS `annee`
    ,`t01`.`raison_sociale` AS `client`
    ,`t01`.`id_client` AS `id_client`
    ,`t96`.`date_realisation` AS `date_realisation`
    , CONCAT('FI ',`t95`.`num_tache_client`,'-',`t96`.`num_intervention_demande`) AS `no_fiche`
    ,`t95`.`titre` AS `titre`
    ,`t96`.`temps_intervention` AS `temps_intervention`
    ,`t96`.`commentaire_axn` AS `commentaire_axn`
    ,(
        SELECT GROUP_CONCAT(`t98`.`prenom`,' ',`t98`.`nom`
            ORDER BY `t98`.`prenom` ASC,`t98`.`nom` ASC SEPARATOR ' | ')
        FROM (`t98_intervenant` `t98`
        JOIN `t97_intervenant_tache` `t97` ON((`t97`.`id_intervenant_fk` = `t98`.`id_intervenant`)))
        WHERE (`t97`.`id_intervention_fk` = `t96`.`id_intervention`)
    ) AS `intervenants`
    ,`t95`.`id_demande_tache` AS `id_demande_tache`
    ,`t96`.`id_intervention` AS `id_intervention`
    ,`t90`.`num_cm` AS `cm_intervention`
    , CONCAT('/index.php?connect_client=',`t01`.`id_client`) AS `connexion_client_gp`
    , CONCAT('/clt_tache.php?id_demande_tache=',`t95`.`id_demande_tache`,'&id_intervention=',`t96`.`id_intervention`) AS `lien_fiche_gp`

FROM 
    (((`t95_demande_intervention` `t95`
    JOIN `t96_intervention` `t96` ON((`t96`.`id_demande_tache_fk` = `t95`.`id_demande_tache`)))
    JOIN `t01_client` `t01` ON((`t01`.`id_client` = `t95`.`id_client_fk`)))
    JOIN `t90_contrat_maintenance` `t90` ON((`t90`.`id_cm` = `t96`.`id_cm_fk`)))

WHERE 
    `t95`.`id_client_fk` NOT in (66,156,1,188) -- hors client 66 CLIENT HORS CM, 156 AXN SYSTEME, 1 AXN, 188 Z PRET AXN
    AND 
    `t96`.`date_realisation` >= '2023-01-01'
    AND 
    (
        (`t01`.`id_client` <> `t90`.`id_client_fk`) 
        OR
        (`t96`.`date_realisation` NOT BETWEEN `t90`.`date_debut` AND `t90`.`date_fin`)
    )

ORDER BY 
    YEAR(`t96`.`date_realisation`) DESC
    ,`t01`.`raison_sociale`
    ,`t96`.`date_realisation`;

-- ----------
-- v05_01_intervention_controle_temps
-- #9001
-- Liste des compte-rendu avec potentielle anomalie (5 types)
-- ----------

DROP VIEW IF EXISTS v05_01_intervention_controle_temps;

CREATE VIEW v05_01_intervention_controle_temps AS

SELECT 
    YEAR(`t96`.`date_realisation`) AS `annee`
    ,`t01`.`raison_sociale` AS `client`
    ,`t01`.`id_client` AS `id_client`
    ,`t96`.`date_realisation` AS `date_realisation`
    , CONCAT('FI ',`t95`.`num_tache_client`,'-',`t96`.`num_intervention_demande`) AS `no_fiche`
    ,`t95`.`titre` AS `titre`
    ,(
        SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(`t97_intervenant_tache`.`temps_intervention_site`)))
        FROM `t97_intervenant_tache`
        WHERE (`t97_intervenant_tache`.`id_intervention_fk` = `t96`.`id_intervention`)
    ) AS `temps_site`
    ,(
        SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(`t97_intervenant_tache`.`temps_intervention_bureau`)))
        FROM `t97_intervenant_tache`
        WHERE (`t97_intervenant_tache`.`id_intervention_fk` = `t96`.`id_intervention`)
    ) AS `temps_bureau`
    ,`t96`.`temps_trajet` AS `temps_trajet`
    ,`t96`.`temps_intervention` AS `temps_intervention`
    ,(
        SELECT `t17_site`.`nom_site`
        FROM `t17_site`
        WHERE (`t17_site`.`id_site` = `t96`.`id_site_fk`)
    ) AS `site_intervention`
    ,(
        SELECT `t90_17_site_cm`.`frais`
        FROM `t90_17_site_cm`
        WHERE 
            ((`t90_17_site_cm`.`id_site_fk` = `t96`.`id_site_fk`) 
            AND 
            (`t90_17_site_cm`.`id_cm_fk` = `t96`.`id_cm_fk`))
    ) AS `temps_theorique_trajet`
    ,`t96`.`commentaire_axn` AS `commentaire_axn`
    ,(
        SELECT GROUP_CONCAT(`t98`.`prenom`,' ',`t98`.`nom`
            ORDER BY `t98`.`prenom` ASC,`t98`.`nom` ASC SEPARATOR ' | ')
        FROM (`t98_intervenant` `t98`
        JOIN `t97_intervenant_tache` `t97` ON((`t97`.`id_intervenant_fk` = `t98`.`id_intervenant`)))
        WHERE (`t97`.`id_intervention_fk` = `t96`.`id_intervention`)
    ) AS `intervenants`
    ,`t95`.`id_demande_tache` AS `id_demande_tache`
    ,`t96`.`id_intervention` AS `id_intervention`
    , CONCAT('/index.php?connect_client=',`t01`.`id_client`) AS `connexion_client_gp`
    , CONCAT('/clt_tache.php?id_demande_tache=',`t95`.`id_demande_tache`,'&id_intervention=',`t96`.`id_intervention`) AS `lien_fiche_gp`

FROM 
    ((`t95_demande_intervention` `t95`
    JOIN `t96_intervention` `t96` ON((`t96`.`id_demande_tache_fk` = `t95`.`id_demande_tache`)))
    JOIN `t01_client` `t01` ON((`t01`.`id_client` = `t95`.`id_client_fk`)))

WHERE 
    `t95`.`id_client_fk` NOT in (66,156,1,188) -- hors client 66 CLIENT HORS CM, 156 AXN SYSTEME, 1 AXN, 188 Z PRET AXN
    AND 
    `t96`.`date_realisation` >= '2023-01-01'

ORDER BY 
    YEAR(`t96`.`date_realisation`) DESC
    ,`t01`.`raison_sociale`
    ,`t96`.`date_realisation`;

-- ----------
-- v05_02_intervention_controle_temps
-- #9001
-- Liste des compte-rendu avec potentielle anomalie (5 types)
-- ----------

DROP VIEW IF EXISTS v05_02_intervention_controle_temps;

CREATE VIEW v05_02_intervention_controle_temps AS

SELECT 
      IF(
        ((`v05`.`temps_trajet` = 0) AND (`v05`.`temps_site` > 0))
        ,'temps sur site mais pas de temps trajet'
        ,''
    ) AS `anomalie_1`
    ,if(
        ((`v05`.`temps_trajet` > 0) AND (`v05`.`temps_bureau` > 0) AND (`v05`.`temps_site` = 0))
        ,'temps bureau et temps trajet mais pas de temps sur site'
        ,''
    ) AS `anomalie_2`
    ,if(
        (ISNULL(`v05`.`site_intervention`) AND (`v05`.`temps_site` > 0))
        ,'temps sur site mais pas de lieu d’intervention'
        ,''
    ) AS `anomalie_3`
    ,if(
        ((`v05`.`id_client` = 11) OR (`v05`.`id_client` = 75)),if(
            ISNULL(`v05`.`site_intervention`)
            ,'pas de lieu d’intervention'
            ,''
        )
        ,''
    ) AS `anomalie_4`
    ,if(
        (TIME_TO_SEC(IFNULL(`v05`.`temps_intervention`,0)) = ((TIME_TO_SEC(IFNULL(`v05`.`temps_site`,0)) + TIME_TO_SEC(IFNULL(`v05`.`temps_bureau`,0))) + TIME_TO_SEC(IFNULL(`v05`.`temps_trajet`,0))))
        ,''
        ,'erreur de calcul sur le temps total'
    ) AS `anomalie_5`
    ,if(
        (( TIME_TO_SEC(IFNULL(`v05`.`temps_site`,0)) + TIME_TO_SEC(IFNULL(`v05`.`temps_bureau`,0)) ) = TIME_TO_SEC(0))
        ,'temps intervention à zéro'
        ,''
    ) AS `anomalie_6`
    ,if(
        ((MINUTE(`v05`.`temps_intervention`) % 15) <> 0)
        ,'temps intervention hors quart d’heure'
        ,''
    ) AS `anomalie_7`
    ,`v05`.`annee` AS `annee`
    ,`v05`.`client` AS `client`
    ,`v05`.`id_client` AS `id_client`
    ,`v05`.`date_realisation` AS `date_realisation`
    ,`v05`.`no_fiche` AS `no_fiche`
    ,`v05`.`titre` AS `titre`
    ,`v05`.`temps_site` AS `temps_site`
    ,`v05`.`temps_bureau` AS `temps_bureau`
    ,`v05`.`temps_trajet` AS `temps_trajet`
    ,`v05`.`temps_intervention` AS `temps_intervention`
    ,`v05`.`site_intervention` AS `site_intervention`
    ,`v05`.`temps_theorique_trajet` AS `temps_theorique_trajet`
    ,`v05`.`commentaire_axn` AS `commentaire_axn`
    ,`v05`.`intervenants` AS `intervenants`
    ,`v05`.`id_demande_tache` AS `id_demande_tache`
    ,`v05`.`id_intervention` AS `id_intervention`
    ,`v05`.`connexion_client_gp` AS `connexion_client_gp`
    ,`v05`.`lien_fiche_gp` AS `lien_fiche_gp`
FROM `v05_01_intervention_controle_temps` v05

-- ----------
-- v06_intervention_controle_temps
-- #9001
-- Liste des compte-rendu avec anomalie (5 types) utilisée dans Savane
-- ----------

DROP VIEW IF EXISTS v06_intervention_controle_temps;

CREATE VIEW v06_intervention_controle_temps AS

SELECT 
      `v05`.`anomalie_1` AS `anomalie_1`
    , `v05`.`anomalie_2` AS `anomalie_2`
    , `v05`.`anomalie_3` AS `anomalie_3`
    , `v05`.`anomalie_4` AS `anomalie_4`
    , `v05`.`anomalie_5` AS `anomalie_5`
    , `v05`.`anomalie_6` AS `anomalie_6`
    ,`v05`.`annee` AS `annee`
    ,`v05`.`client` AS `client`
    ,`v05`.`id_client` AS `id_client`
    ,`v05`.`date_realisation` AS `date_realisation`
    ,`v05`.`no_fiche` AS `no_fiche`
    ,`v05`.`titre` AS `titre`
    ,`v05`.`temps_site` AS `temps_site`
    ,`v05`.`temps_bureau` AS `temps_bureau`
    ,`v05`.`temps_trajet` AS `temps_trajet`
    ,`v05`.`temps_intervention` AS `temps_intervention`
    ,`v05`.`site_intervention` AS `site_intervention`
    ,`v05`.`temps_theorique_trajet` AS `temps_theorique_trajet`
    ,`v05`.`commentaire_axn` AS `commentaire_axn`
    ,`v05`.`intervenants` AS `intervenants`
    ,`v05`.`id_demande_tache` AS `id_demande_tache`
    ,`v05`.`id_intervention` AS `id_intervention`
    ,`v05`.`connexion_client_gp` AS `connexion_client_gp`
    ,`v05`.`lien_fiche_gp` AS `lien_fiche_gp`
    
FROM `v05_02_intervention_controle_temps` `v05`
WHERE 
    NOT(
        `v05`.`anomalie_1` = ''
        AND `v05`.`anomalie_2` = ''
        AND `v05`.`anomalie_3` = ''
        AND `v05`.`anomalie_4` = ''
        AND `v05`.`anomalie_5` = ''
        AND `v05`.`anomalie_6` = ''
    )

;