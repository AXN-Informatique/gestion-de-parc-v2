<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_poste = $_GET["id_poste"];

$NomPoste 	= GetUnicData($TblPoste, "id_poste = ".$id_poste, "nom_poste");
WriteTitrePage("Logiciels du poste : ".$NomPoste, "img_titre_logiciel.gif");

/**
 * Préparation d'un tableau de la liste des logiciels du client
 */
$query = " SELECT * FROM ".$TblCLTLogiciel." LEFT JOIN ".$TblPosteLogiciel." ON id_client_logiciel_fk = id_client_logiciel ".$SQL_WhereClient." ";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
$tab_logiciels_client = array();
while ($data = mysql_fetch_assoc($result)){
	//	Logiciels du client
	$tab_logiciels_client['logiciels'][$data['id_client_logiciel']] = $data;
	//	Logiciels du client associés au poste
	if($data['id_poste_fk'] == $id_poste){
		$tab_logiciels_client['logiciels_poste'][$data['id_client_logiciel']] = $data;
	}
}

/**
 * Liste des logiciels pour ce poste
 */
//	Validation du formulaire
if ($_POST["submit"] != ""){
	//	Si suppression d'un logiciel depuis un poste
	if($_POST['type_action'] == 'delete'){
		$liste_delete = array();
		
		//	Si des logiciels sont associés au poste, on prépare la liste de ceux à supprimer du poste (si non coché)
		if(isset($tab_logiciels_client['logiciels_poste'])){
			foreach($tab_logiciels_client['logiciels_poste'] as $id_logiciel => $infos){
				//	Liste des logiciels à supprimer du poste
				if(!isset($_POST[$id_logiciel])){
					$liste_delete[$id_logiciel] = $id_logiciel;
				}
			}
		}
		//	Si des logiciels sont à désassocier du poste
		if(!empty($liste_delete)){
			$query = " DELETE FROM ".$TblPosteLogiciel."	WHERE id_poste_fk = ".$id_poste." 
			AND id_client_logiciel_fk IN (".implode($liste_delete,',').")";
			
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
	//	Si ajout d'un logiciel à un poste
	}elseif($_POST['type_action'] == 'insert'){
		$liste_insert = array();
		
		//	Si des logiciels existent pour le client, on prépare la liste de ceux à ajouter au poste (si coché)
		if(isset($tab_logiciels_client['logiciels'])){
			foreach($tab_logiciels_client['logiciels'] as $id_logiciel => $infos){
				//	Liste des logiciels à ajouter au poste (si pas déja associé)
				if(isset($_POST[$id_logiciel]) && (array_key_exists(id_logiciel, $tab_logiciels_client['logiciels_poste']) == false)){
					$liste_insert[$id_logiciel] = "(".$id_poste.", ".$id_logiciel.")";
				}
			}
		}		
		//	Si des logiciels sont à associer au poste
		if(!empty($liste_insert)){
			$query = "INSERT INTO ".$TblPosteLogiciel." (id_poste_fk, id_client_logiciel_fk) 
			VALUES ".implode($liste_insert, ',');

			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
	}

    // fiche complété
    $id_poste_modele_fk = GetUnicData($TblPoste, "id_poste = ".$id_poste, "id_poste_modele_fk");

	if ($id_poste_modele_fk) {
        $query = "SELECT * FROM type_poste_avec_ecran WHERE id_type_poste_fk = (SELECT id_type_poste_fk FROM ".$TblPosteModel . " WHERE id_poste_modele = " . $id_poste_modele_fk . ")";
        $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        $typePosteAvecEcran = mysql_fetch_array($result);
    } else {
        $typePosteAvecEcran = null;
    }

    $query = "SELECT * FROM t03_poste WHERE id_poste =" . $id_poste;
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    $poste = mysql_fetch_array($result);

    $query = "SELECT * FROM ".$TblUser." INNER JOIN ".$TblPosteUser." ON id_utilisateur_fk = id_utilisateur AND id_poste_fk = ".$id_poste." ORDER BY nom";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    $utilisateursDuPoste = mysql_fetch_array($result);

    $query = "SELECT * FROM ".$TblEcran." INNER JOIN ".$TblPosteEcran." ON id_ecran_fk = id_ecran AND id_poste_fk = ".$id_poste." LEFT JOIN ".$TblListe." ON id_liste = id_marque_ecran_fk ORDER BY libelle, modele_ecran";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    $ecrans = mysql_fetch_array($result);

    $query = "SELECT libelle, nom_logiciel, id_type_licence_fk, nb_licence_poste, id_client_logiciel, date_achat, num_serie FROM ".$TblCLTLogiciel." RIGHT JOIN ".$TblPosteLogiciel." ON id_client_logiciel_fk = id_client_logiciel AND id_poste_fk = ".$id_poste." LEFT JOIN ".$TblLogiciel." ON id_logiciel = id_logiciel_fk LEFT JOIN ".$TblListe." ON id_liste = id_editeur_fk ".$SQL_WhereClient." ORDER BY libelle";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    $logicielsInstalles = mysql_fetch_array($result);

    $query = "SELECT * FROM ".$TblPosteProto." WHERE id_poste_fk = ".$id_poste." ORDER BY nom_ordinateur";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    $protocolesReseau = mysql_fetch_array($result);

    if ($poste["nom_poste"] &&
        $poste["id_poste_modele_fk"] &&
        $poste["id_site_fk"] &&
        $poste["id_service_fk"] &&
        $poste["num_serie"] &&
        $poste["date_achat"] &&
        $poste["duree_garantie"] &&
        $poste["id_processeur_fk"] &&
        $poste["taille_disque_dur"] &&
        $poste["taille_memoire"] &&
        $poste["id_type_memoire_fk"] &&
        $poste["id_os_fk"] &&
        $utilisateursDuPoste &&
        (($typePosteAvecEcran && $ecrans) || !$typePosteAvecEcran) &&
        $logicielsInstalles &&
        ($protocolesReseau && ($protocolesReseau['nom_ordinateur'] && $protocolesReseau['domaine'] && ($protocolesReseau['dhcp'] != 0 || $protocolesReseau['adresse_ip'] !='...')))
    ) {
        $ficheComplete = 1;
    } else {
        $ficheComplete = 0;
    }

    $query = 	"UPDATE t03_poste SET fiche_complete = ".$ficheComplete." WHERE id_poste = ".$id_poste;
    mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
parent.opener.location.reload();
<!--
//window.opener.location.href = window.opener.location.href;
window.opener.frm.submit.click();
self.close();

//-->
</SCRIPT>
<?
// validation du formulaire
}
?>

<form action="<?= $FileName ?>" method="post" name="frm1">
<input type="hidden" name="type_action" value="delete">
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
		WriteBoxData2Begin("", "&nbsp;Liste des logiciels pour ce poste", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Éditeur</td>
					<td nowrap>Logiciel</td>
					<td nowrap>N° de série</td>
					<td nowrap>Type de licence</td>
					<td nowrap>Nb postes autorisés</td>
					<td nowrap>Installé sur</td>
					<td nowrap align="center"><img src="img/ico_checkbox_titre.gif" alt="" border="0"></td>
				</tr>
<?
// Liste des logiciels du client associés au poste
$query = "SELECT DISTINCT id_client_logiciel 
FROM ".$TblCLTLogiciel." 
LEFT JOIN ".$TblLogiciel." 
ON id_logiciel = id_logiciel_fk 
LEFT JOIN ".$TblListe." 
ON id_liste = id_editeur_fk 
LEFT JOIN ".$TblPosteLogiciel." 
ON id_client_logiciel_fk = id_client_logiciel"
.$SQL_WhereClient." AND id_poste_fk = ".$_GET["id_poste"]." 
ORDER BY libelle, nom_logiciel";

$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if (GetRecordCount($TblPosteLogiciel, "id_poste_fk = ".$id_poste." AND id_client_logiciel_fk = ".$data["id_client_logiciel"]) > 0) { $Checked = " checked"; }
	else { $Checked = ""; }
	
	$id_logiciel_fk = GetUnicData($TblCLTLogiciel,"id_client_logiciel = ".$data["id_client_logiciel"],"id_logiciel_fk");
	$id_editeur_fk = GetUnicData($TblLogiciel,"id_logiciel = ".$id_logiciel_fk ,"id_editeur_fk");
	if ($id_editeur_fk == "") {$id_editeur_fk = "19";}
	$id_type_licence_fk = GetUnicData($TblCLTLogiciel,"id_client_logiciel = ".$data["id_client_logiciel"],"id_type_licence_fk");
	if ($id_type_licence_fk == "") {$id_type_licence_fk = "38";}
	
	if (!is_null($data["id_type_licence_fk"])) { $Licence = GetUnicData($TblListe, "id_liste = ".$data["id_type_licence_fk"], "libelle"); } else { $Licence = ""; }
	$NBPostes	= GetRecordCount($TblPosteLogiciel, " id_client_logiciel_fk = ".$data["id_client_logiciel"]);
	if ($NBPostes > 1) { $LibPoste = " postes"; } else { $LibPoste = " poste"; }
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'">
					<td nowrap><?= GetUnicData($TblListe,"id_liste = ".$id_editeur_fk,"libelle"); ?></td>
					<td nowrap><?= GetUnicData($TblLogiciel,"id_logiciel = ".$id_logiciel_fk,"nom_logiciel"); ?></td>					
					<td nowrap><?= GetUnicData($TblCLTLogiciel,"id_client_logiciel = ".$data["id_client_logiciel"],"num_serie"); ?></td>					
					<td nowrap><?= GetUnicData($TblListe,"id_liste = ".$id_type_licence_fk,"libelle"); ?></td>
					<td nowrap align="right"><?= GetUnicData($TblCLTLogiciel,"id_client_logiciel = ".$data["id_client_logiciel"],"nb_licence_poste"); ?></td>
					<td nowrap align="right"><?= $NBPostes.$LibPoste; ?></td>
					<td nowrap align="center"><input name="<?= $data["id_client_logiciel"]; ?>" type="checkbox" value="<?= $data["id_client_logiciel"]; ?>"<?=$Checked;?>></td>
				</tr>
<?
}
?>
			</table>

		</td>			
<?php
		WriteBoxData2End();
?>
    </tr>
</table>
<br>
<?
WriteBTNFormPop($ShortFileName);
?>
</form>
<?
/**
 * /Liste des logiciels pour ce poste
 */

/**
 * Liste des logiciels client
 */
?>
<form action="<?= $FileName ?>" method="post" name="frm">
<input type="hidden" name="type_action" value="insert">
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
    <tr>
        <td>
            <?php Descript('Affectation d’un logiciel multipostes déjà créé (cocher la case en bout de ligne)');?>
        </td>
    </tr>
    <tr>
        <td>
<?
        WriteBoxData2Begin("", "&nbsp;Liste des logiciels client", "", "", "", "");
?>
            <table width="100%" border="0" cellspacing="01" cellpadding="0">
                <tr class="TDDataListTitre">
                    <td nowrap>Éditeur</td>
                    <td nowrap>Logiciel</td>
                    <td nowrap>N° de série</td>
                    <td nowrap>Type de licence</td>
                    <td nowrap>Nb postes autorisés</td>
                    <td nowrap>Installé sur</td>
                    <td nowrap align="center"><img src="img/ico_checkbox_titre.gif" alt="" border="0"></td>
                </tr>
<?
$query = "SELECT DISTINCT id_client_logiciel 
FROM ".$TblCLTLogiciel." 
LEFT JOIN ".$TblLogiciel." 
ON id_logiciel = id_logiciel_fk 
LEFT JOIN ".$TblListe." 
ON id_liste = id_editeur_fk 
LEFT JOIN ".$TblPosteLogiciel." 
ON id_client_logiciel_fk = id_client_logiciel"
.$SQL_WhereClient." AND id_logiciel NOT IN
(
	SELECT id_logiciel_fk
	FROM ".$TblCLTLogiciel." 
	LEFT JOIN ".$TblPosteLogiciel." 
	ON id_client_logiciel_fk = id_client_logiciel
	WHERE t01_08_actif = '1' AND id_poste_fk = ".$_GET["id_poste"]."
)
ORDER BY libelle, nom_logiciel";

$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
    if (GetRecordCount($TblPosteLogiciel, "id_poste_fk = ".$id_poste." AND id_client_logiciel_fk = ".$data["id_client_logiciel"]) > 0) { $Checked = " checked"; }
    else { $Checked = ""; }
    
    $id_logiciel_fk = GetUnicData($TblCLTLogiciel,"id_client_logiciel = ".$data["id_client_logiciel"],"id_logiciel_fk");
    $id_editeur_fk = GetUnicData($TblLogiciel,"id_logiciel = ".$id_logiciel_fk ,"id_editeur_fk");
    if ($id_editeur_fk == "") {$id_editeur_fk = "19";}
    $id_type_licence_fk = GetUnicData($TblCLTLogiciel,"id_client_logiciel = ".$data["id_client_logiciel"],"id_type_licence_fk");
    if ($id_type_licence_fk == "") {$id_type_licence_fk = "38";}
    
    if (!is_null($data["id_type_licence_fk"])) { $Licence = GetUnicData($TblListe, "id_liste = ".$data["id_type_licence_fk"], "libelle"); } else { $Licence = ""; }
    $NBPostes   = GetRecordCount($TblPosteLogiciel, " id_client_logiciel_fk = ".$data["id_client_logiciel"]);
    if ($NBPostes > 1) { $LibPoste = " postes"; } else { $LibPoste = " poste"; }
    if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
                <tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'">
                    <td nowrap><?= GetUnicData($TblListe,"id_liste = ".$id_editeur_fk,"libelle"); ?></td>
                    <td nowrap><?= GetUnicData($TblLogiciel,"id_logiciel = ".$id_logiciel_fk,"nom_logiciel"); ?></td>                   
                    <td nowrap><?= GetUnicData($TblCLTLogiciel,"id_client_logiciel = ".$data["id_client_logiciel"],"num_serie"); ?></td>                    
                    <td nowrap><?= GetUnicData($TblListe,"id_liste = ".$id_type_licence_fk,"libelle"); ?></td>
                    <td nowrap align="right"><?= GetUnicData($TblCLTLogiciel,"id_client_logiciel = ".$data["id_client_logiciel"],"nb_licence_poste"); ?></td>
                    <td nowrap align="right"><?= $NBPostes.$LibPoste; ?></td>
                    <td nowrap align="center"><input name="<?= $data["id_client_logiciel"]; ?>" type="checkbox" value="<?= $data["id_client_logiciel"]; ?>"<?=$Checked;?>></td>
                </tr>
<?
}
?>
            </table>

        </td>
        <?php
        /**
         * Maj BTU - 02/08/2012
         * Correction Tableau HTML
         */
        WriteBoxData2End();
        ?>
    </tr>
</table>
<br>
<?
WriteBTNFormPop($ShortFileName);
?>
</form>
<?
/**
 * /Liste des logiciels client
 */

/**
 *  Affectation d’un logiciel non créé pour ce client 
 */
// validation du formulaire
if ($_POST["id_logiciel_fk"] != "")
{
	if ($_POST["id_type_licence_fk"] == "") { $id_type_licence_fk 	= "NULL"; } else { $id_type_licence_fk 	= $_POST["id_type_licence_fk"]; 			}
	if ($_POST["nb_licence_poste"] 	 == "") { $nb_licence_poste 	= "NULL"; } else { $nb_licence_poste 	= $_POST["nb_licence_poste"]; 	 			}
	if ($_POST["date_achat"] 		 == "") { $date_achat 			= "NULL"; } else { $date_achat 		 	= "'".dateFRtoUS($_POST["date_achat"])."'";	}
	$query = 	"INSERT INTO ".$TblCLTLogiciel." (id_client_fk, id_logiciel_fk, num_serie, date_achat, id_type_licence_fk, nb_licence_poste)
				 VALUES(".$Log_id_client.", ".$_POST["id_logiciel_fk"].", '".$_POST["num_serie"]."', ".$date_achat."".
				 ", ".$id_type_licence_fk.", ".$nb_licence_poste.")";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$id_client_logiciel = mysql_insert_id();
	
	$RedirectFile = $FileName."&id_client_logiciel=".$id_client_logiciel;
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "<?=$RedirectFile;?>";
//-->
</SCRIPT>
<?
// validation du formulaire
}
?>

<form action="<?= $FileName ?>" method="post" name="frmAdd" _onsubmit="return CheckForm()">
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
    <tr>
        <td>
<?
        WriteBoxData2Begin("", "&nbsp;Affectation d’un logiciel non créé pour ce client", "", "", "", "");
?>
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Logiciel</td>
				<td class="TDFormData">
					<select name="id_logiciel_fk" class="<?=$ClassForm;?>" <?=$Disabled;?>>
<?
$query = "SELECT id_logiciel, nom_logiciel, libelle FROM ".$TblLogiciel." LEFT JOIN ".$TblListe." ON id_liste = id_editeur_fk WHERE t08_actif = '1' ORDER BY libelle, nom_logiciel";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_logiciel"] == $id_logiciel_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_logiciel"]; ?>"<?=$Selected;?>><?= $data["libelle"]." - ".$data["nom_logiciel"]; ?></option>
<?
}
?>
					</select><?=WriteIcoPopAddToCommon("logiciel_pop.php", 500, 340);?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">N° série</td>
				<td class="TDFormData"><input type="text" name="num_serie" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="53" value="<?=$num_serie;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Date achat</td>
				<td class="TDFormData"><input type="text" name="date_achat" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="10" value="<?=dateUStoFR($date_achat);?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Type licence</td>
				<td class="TDFormData">
					<select name="id_type_licence_fk" class="<?=$ClassForm;?>" <?=$Disabled;?>>
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'type_licence' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_type_licence_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("type_licence", "frm.id_type_licence_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">Licence</td>
				<td class="TDFormData"><input type="text" name="nb_licence_poste" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="3" value="<?=$nb_licence_poste;?>"> postes</td>
			</tr>
		</table>		
		<?php WriteBoxData2End();?>
        </td>
    </tr>
</table>
<br>
<?
    WriteBTNForm2Pop();
?>
</form>		
<?
/**
 *  /Affectation d’un logiciel non créé pour ce client 
 */
?>

<? include "inc/bas_pop.php"; ?>

