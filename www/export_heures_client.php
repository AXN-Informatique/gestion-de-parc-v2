<?php
//require_once 'inc/config.php';
include "inc/haut.php";
//require_once 'class/exportexcel.class.php';

if (empty($_SESSION["Log_login"]) || $LogProfil != "ADM") {
    exit;
}

$xlsFilename = 'export_heures_client.xls';
$xlsPath     = 'export/';

if (count($_GET) > 0 && 1 == 2) {
    
    $sql = "
    SELECT 
        (SELECT raison_sociale FROM t01_client WHERE id_client = demande.id_client_fk)  AS 'Client',
        (SELECT num_cm FROM t90_contrat_maintenance  WHERE id_cm = id_cm_fk)            AS 'Contrat',
        `num_tache_client`                                                              AS 'N° demande ', 
        `titre`                                                                         AS 'Titre demande', 
        date_format(date_demande, '%d/%m/%Y')                                           AS 'Date demande', 
        num_intervention_demande                                                        AS 'N° compte-rendu', 
        date_format(date_realisation, '%d/%m/%Y')                                       AS 'Date intervention ', 
        date_format(date_realisation, '%Y')                                             AS 'Année intervention ',
        date_format(date_realisation, '%m')                                             AS 'Mois intervention ',
        date_format(date_realisation, '%Y-%m')                                          AS 'Année-mois intervention ',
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
            )                                                                           AS 'Element concerné',
        pieces_vente                                                                    AS 'Pièce de vente',
        nom_site                                                                        AS 'Lieu intervention',  
        (
            SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(temps_intervention_site))) 
            FROM t97_intervenant_tache 
            WHERE id_intervention_fk = id_intervention
        )                                                                               AS 'Temps sur site',
        (
            SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(temps_intervention_bureau))) 
            FROM t97_intervenant_tache 
            WHERE id_intervention_fk = id_intervention
        )                                                                               AS 'Temps bureau',
        temps_intervention                                                              AS 'Temps total intervention',
        temps_trajet                                                                    AS 'Dont temps trajet',
        libelle                                                                         AS 'Etat demande'
        
     FROM `t95_demande_intervention` demande 
     INNER JOIN t96_intervention ON id_demande_tache_fk = `id_demande_tache` 
     LEFT JOIN t17_site ON id_site_fk = id_site
     LEFT JOIN  t00_liste ON id_etat_fk = id_liste
     LEFT JOIN t03_poste ON id_poste_fk = id_poste
     LEFT JOIN t10_imprimante ON id_imprimante_fk = id_imprimante
     LEFT JOIN t15_element_reseau ON id_element_reseau_fk = id_element_reseau
     WHERE demande.`id_client_fk` = ".$Log_id_client."
     ORDER BY demande.id_client_fk, num_tache_client, num_intervention_demande
    ";
    
    $export = new ExportExcel();
    $export->setXlsFilename($xlsFilename);
    $export->setXlsPath($xlsPath);
    $export->initSpreadsheet();
    
    $export->setSql($sql);
    $export->setWorksheetHeader('sql_as'); // 'sql_as' pour générer automatiquement les entêtes depuis le SQL
    $i = 0;
    $export->setStyleDataTableau(
        array(
            ++$i => ExportExcel::STYLE_DATA_TEXT,       // client
            ++$i => ExportExcel::STYLE_DATA_TEXT,       // contrat
            ++$i => ExportExcel::STYLE_DATA_INT,        // # demande
            ++$i => ExportExcel::STYLE_DATA_TEXT,       // titre demande
            ++$i => ExportExcel::STYLE_DATA_DATE_FR,    // date demande
            ++$i => ExportExcel::STYLE_DATA_INT,        // # compte-rendu
            ++$i => ExportExcel::STYLE_DATA_DATE_FR,    // date inter
            ++$i => ExportExcel::STYLE_DATA_INT,        // année inter
            ++$i => ExportExcel::STYLE_DATA_INT,        // mois inter
            ++$i => ExportExcel::STYLE_DATA_TEXT,       // année-moi inter
            ++$i => ExportExcel::STYLE_DATA_TEXT,       // élément
            ++$i => ExportExcel::STYLE_DATA_TEXT,       // pièce de vente
            ++$i => ExportExcel::STYLE_DATA_TEXT,       // lieu inter
            ++$i => ExportExcel::STYLE_DATA_DUREE,      // temps sur site
            ++$i => ExportExcel::STYLE_DATA_DUREE,      // temps bureau
            ++$i => ExportExcel::STYLE_DATA_DUREE,      // temps total
            ++$i => ExportExcel::STYLE_DATA_DUREE,      // temps trajet
            ++$i => ExportExcel::STYLE_DATA_TEXT,       // état demande
        )
    );
    $export->addWorksheetTitle('Export interventions CM');
    $export->addWorksheetTitle($Log_client);
    $export->addWorksheet('Interventions CM', true);
    
    $export->closeSpreadsheet();
    $xlsFullPath = $export->getXlsFullPath();
    unset($export);
}
/*
header("Content-Disposition: attachment; filename=".$xlsFilename) ;
header("Content-Type: application/force-download") ;
header("Content-Transfer-Encoding: binary"); 
header("Content-Length: ".filesize($xlsFullPath)) ;
header("Pragma: ") ;
header("Cache-Control: must-revalidate, post-check=0, pre-check=0") ;
header("Expires: 0") ;
readfile($xlsFullPath) ;
*/
//exit;

//include "inc/haut.php";

$option_pattern = '
    <option value="%s">%s</option>
';
$cm_list = '';
$sql = "SELECT * FROM ".$TblCM.$SQL_WhereClient;
$res = mysql_query($sql);
while ($data = mysql_fetch_assoc($res)) {
    $cm_list .= sprintf($option_pattern, $data["id_cm"], $data["num_cm"]);
}

WriteTitrePage("Export des heures pour ".$Log_client, "ext_xls.gif");
?>

<div style="margin-left: 20px;">
<?
    WriteBoxData2Begin("", "&nbsp;Critères de sélection", "", "ico_search.gif", "", "");
?>
    <form method="get" action="export_heures_client.xls.php" style="margin: 10px;">
    <table width="100%" border="0" cellspacing="0" cellpadding="0">
        <tr>
            <td class="TDFormTitre">Contrat</td>
            <td class="TDFormData">
                <select name="id_cm_fk" id="id_cm_fk" class="<?php echo $ClassForm;?>">
                    <option value="">Tous</option>
                    <option value="hors_cm">Hors CM</option>
                    <?php echo $cm_list; ?>
                </select>
            </td>
            <td class="TDFormData" colspan="3">&nbsp;</td>
        </tr><tr>
            <td class="TDFormTitre" nowrap>Dates demandes entre le</td>
            <td class="TDFormData"><input type="text" name="date_demande_du" name="date_demande_du" value="" size="10" style="text-align: center;"></td>
            <td class="TDFormTitre" nowrap>et le</td>
            <td class="TDFormData"><input type="text" name="date_demande_au" name="date_demande_au" value="" size="10" style="text-align: center;"></td>
            <td class="TDFormData">&nbsp;</td>
        </tr><tr>
            <td class="TDFormTitre" nowrap>Dates inter entre le</td>
            <td class="TDFormData"><input type="text" name="date_inter_du" name="date_inter_du" value="" size="10" style="text-align: center;"></td>
            <td class="TDFormTitre" nowrap>et le</td>
            <td class="TDFormData"><input type="text" name="date_inter_au" name="date_inter_au" value="" size="10" style="text-align: center;"></td>
            <td class="TDFormData" nowrap align="right">
                <input type="submit" name="Valider" value="Générer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
                <input type="reset" name="Annuler" value="Effacer" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
            </td>
        </tr>
    </table>
    
    </form>
<?
    WriteBoxData2End();
?>
</div>
<?php
include "inc/bas.php";
?>