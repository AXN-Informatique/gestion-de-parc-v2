<?php
/**
 * @todo
 *      - mettre entête totaux en haut, éventuellement formaté différemment
 *      - totaux par contrat (y.c. hors CM) + généraux
 *      + nom du fichier
 *      + nom de la feuille (même que nom de fichier)
 *      - intégration style
 *      - heures en police blanche si 00:00:00
 *      - autre colonne avec mois en lettres
 *      - enlever colonne client et mettre l'info en entête
 *      + faire filtres en amont
 */
require_once 'inc/config.php';

if (empty($_SESSION["Log_login"]) || $LogProfil != "ADM") {
    exit;
}

$sql_and = null;

if (isset($_GET['id_cm_fk']) && !empty($_GET['id_cm_fk'])) {
    if ($_GET['id_cm_fk'] == 'hors_cm') {
        $sql_and .= " AND (id_cm_fk IS NULL OR id_cm_fk = 0)";
    } else {
        $sql_and .= " AND id_cm_fk = ".$_GET['id_cm_fk'];
    }
}

if (isset($_GET['date_demande_du']) && !empty($_GET['date_demande_du'])) {
    $sql_and .= sprintf(" AND date_demande >= '%s'", datefrtous($_GET['date_demande_du']));
}
if (isset($_GET['date_demande_au']) && !empty($_GET['date_demande_au'])) {
    $sql_and .= sprintf(" AND date_demande <= '%s'", datefrtous($_GET['date_demande_au']));
}

if (isset($_GET['date_inter_du']) && !empty($_GET['date_inter_du'])) {
    $sql_and .= sprintf(" AND date_realisation >= '%s'", datefrtous($_GET['date_inter_du']));
}
if (isset($_GET['date_inter_au']) && !empty($_GET['date_inter_au'])) {
    $sql_and .= sprintf(" AND date_realisation <= '%s'", datefrtous($_GET['date_inter_au']));
}

$sql = "
    SELECT 
        (SELECT raison_sociale FROM t01_client WHERE id_client = demande.id_client_fk)  AS client,
        (SELECT num_cm FROM t90_contrat_maintenance  WHERE id_cm = id_cm_fk)            AS num_contrat,
        `num_tache_client`                                                              AS num_demande, 
        `titre`                                                                         AS titre_demande, 
        date_format(date_demande, '%d/%m/%Y')                                           AS date_demande, 
        num_intervention_demande                                                        AS num_cr, 
        date_format(date_realisation, '%d/%m/%Y')                                       AS date_inter, 
        date_format(date_realisation, '%Y')                                             AS annee_inter,
        date_format(date_realisation, '%m')                                             AS mois_inter,
            if (
                nom_poste IS not NULL , 
                nom_poste,
                if (
                    nom_imprimante IS not NULL,
                    nom_imprimante,
                    if (
                        libelle_element IS not NULL ,
                        libelle_element,
                        'Parc général'
                    )
                )
            )                                                                           AS element,
        demande.num_affaire                                                             AS numero_affaire,
        t19.designation                                                                 AS compte_rendu_designation,
                    if (
                id_client_logiciel_fk IS not NULL , 
                CONCAT(sujet, ': ', t08.nom_logiciel),
                sujet
            )                                                                           AS sujet_intervention,
        if (sujet_install = 0 , 'Non', 'Oui')                                           AS installation,
        if (sujet_maintenance = 0 , 'Non', 'Oui')                                       AS maintenance,
        if (sujet_formation = 0 , 'Non', 'Oui')                                         AS formation,
        pieces_vente                                                                    AS piece_de_vente,
        nom_site                                                                        AS lieu_inter,  
        (
            SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(temps_intervention_site))) 
            FROM t97_intervenant_tache 
            WHERE id_intervention_fk = id_intervention
        )                                                                               AS temps_sur_site,
        (
            SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(temps_intervention_bureau))) 
            FROM t97_intervenant_tache 
            WHERE id_intervention_fk = id_intervention
        )                                                                               AS temps_bureau,
        temps_trajet                                                                    AS temps_trajet,
        temps_intervention                                                              AS temps_inter,
        date_format(date_mail, '%d/%m/%Y')                                              AS date_mail,
        libelle                                                                         AS etat_demande
        
     FROM `t95_demande_intervention` demande 
     INNER JOIN t96_intervention ON id_demande_tache_fk = `id_demande_tache` 
     LEFT JOIN t17_site ON id_site_fk = id_site
     LEFT JOIN  t00_liste ON id_etat_fk = id_liste
     LEFT JOIN t03_poste ON id_poste_fk = id_poste
     LEFT JOIN t10_imprimante ON id_imprimante_fk = id_imprimante
     LEFT JOIN t15_element_reseau ON id_element_reseau_fk = id_element_reseau
     LEFT JOIN t19_objets_compte_rendu AS t19 ON id_objet_compte_rendu_fk = id_objet_compte_rendu
     LEFT JOIN t01_08_client_logiciel AS t01_08 ON id_client_logiciel_fk = id_client_logiciel
     LEFT JOIN t08_logiciel as t08 ON t08.id_logiciel = t01_08.id_logiciel_fk
     WHERE demande.`id_client_fk` = ".$Log_id_client."
     ".$sql_and."
     ORDER BY demande.id_client_fk, num_tache_client, num_intervention_demande
";
/*
echo '<pre>';
print_r($sql);
echo '<pre>';
exit;
*/
$res = mysql_query($sql);

$entete_datas = '
<table border="1">
    <tr>
        <th>Client</th>
        <th>N° contrat</th>
        <th>N° demande</th>
        <th>Date demande</th>
        <th>Titre demande</th>
        <th>N° compte-rendu</th>
        <th>Élément</th>
        <th>N° affaire</th>
        <th>Objet compte-rendu</th>
        <th>Sujet intervention</th>
        <th>Installation</th>
        <th>Maintenance</th>
        <th>Formation</th>
        <th>Pièce de vente</th>
        <th>Lieu inter</th>
        <th>Temps sur site</th>
        <th>Temps bureau</th>
        <th>Temps trajet</th>
        <th>Temps total</th>
        <th>État demande</th>
        <th>Date inter</th>
        <th>Année inter</th>
        <th>Mois inter</th>
        <th>Envoi par mail</th>
    </tr>
';

$pattern = '
    <tr>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
    </tr>
';

$pattern_total = '
    <tr>
        <td>%s</td>
        <td>%s</td>
        <td style="background: silver; font-weight: bold;">%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td style="background: silver; font-weight: bold;">%s</td>
        <td style="background: silver; font-weight: bold;">%s</td>
        <td style="background: silver; font-weight: bold;">%s</td>
        <td style="background: silver; font-weight: bold;">%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
        <td>%s</td>
    </tr>
';

$totaux = array();
$totaux['temps_sur_site']   = 0;
$totaux['temps_bureau']     = 0;
$totaux['temps_trajet']     = 0;
$totaux['temps_inter']      = 0;

$xls_content = $entete_datas;

$i = 1;
while ($data = mysql_fetch_assoc($res)) {
    $i++;

    $xls_content .= sprintf(
        $pattern,
        $data['client'],
        $data['num_contrat'],
        $data['num_demande'],
        $data['date_demande'],
        $data['titre_demande'],
        $data['num_cr'],
        $data['element'],
        $data['numero_affaire'],
        $data['compte_rendu_designation'],
        $data['sujet_intervention'],
        $data['installation'],
        $data['maintenance'],
        $data['formation'],
        $data['piece_de_vente'],
        $data['lieu_inter'],
        $data['temps_sur_site'],
        $data['temps_bureau'],
        $data['temps_trajet'],
        $data['temps_inter'],
        $data['etat_demande'],
        $data['date_inter'],
        $data['annee_inter'],
        $data['mois_inter'],
        (($data['date_mail'] == '00/00/0000') ? '' : $data['date_mail'])
    );

    $totaux['temps_sur_site']   += $data['temps_sur_site'];
    $totaux['temps_bureau']     += $data['temps_bureau'];
    $totaux['temps_trajet']     += $data['temps_trajet'];
    $totaux['temps_inter']      += $data['temps_inter'];

    $totaux['installation'] += ($data['installation'] == 'Oui' ? 1 : 0);
    $totaux['maintenance'] += ($data['maintenance'] == 'Oui' ? 1 : 0);
    $totaux['formation'] += ($data['formation'] == 'Oui' ? 1 : 0);
}
$xls_content .= '
</table>
';


//// totaux
//$xls_content .= '<br><br>';
//
//$xls_content .= $entete_datas;
//
//$xls_content .= sprintf(
//    $pattern_total,
//    '',
//    '',
//    '=CONCATENER(NBVAL(A2:A'.$i.'); " demandes")',
//    '',
//    '',
//    '',
//    '',
//    '',
//    '',
//    '',
//    $totaux['installation'],
//    $totaux['maintenance'],
//    $totaux['formation'],
//    '',
//    '',
//    '=SOMME(J2:J'.$i.')',
//    '=SOMME(K2:K'.$i.')',
//    '=SOMME(L2:L'.$i.')',
//    '=SOMME(M2:M'.$i.')',
//    '',
//    '',
//    '',
//    '',
//    ''
//);
//
//$xls_content .= '
//</table>
//';


header("Content-Type: application/vnd.ms-excel");
header("pragma: Public");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("content-disposition: attachment;filename=export_heures_cm.xls");

echo $xls_content;