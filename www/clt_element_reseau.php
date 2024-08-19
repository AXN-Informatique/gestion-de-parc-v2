<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Éléments réseau", "ico_tache_element_reseau.gif");

$id_element_reseau = $_GET["id_element_reseau"];

// validation du formulaire
if ($_POST["libelle_element"] != "")
{
	if (($_POST["adresse_ip_1"] == "" || is_null($_POST["adresse_ip_1"])) or ($_POST["adresse_ip_2"] == "" || is_null($_POST["adresse_ip_2"])) or ($_POST["adresse_ip_3"] == "" || is_null($_POST["adresse_ip_3"])) or ($_POST["adresse_ip_4"] == "" || is_null($_POST["adresse_ip_4"]))) {
		$AdressIP 	= "NULL";
	}else{
		$AdressIP = "'".$_POST["adresse_ip_1"].".".$_POST["adresse_ip_2"].".".$_POST["adresse_ip_3"].".".$_POST["adresse_ip_4"]."'";
	}
	// mise à jour
	if ( $id_element_reseau != "")
	{
		$query = 	"UPDATE ".$TblElementReseau." SET libelle_element = '".$_POST["libelle_element"]."', element_reseau_actif = '".$_POST["element_reseau_actif"]."', caracteristiques_element = '".encrypt($_POST["caracteristiques_element"])."', adresse_ip = ".$AdressIP	.
					" WHERE id_element_reseau = ".$id_element_reseau;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

		$RedirectFile = $FileName;
	}
	// /mise à jour

	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblElementReseau." (id_client_fk, libelle_element, caracteristiques_element, adresse_ip)
					 VALUES(".$Log_id_client.", '".$_POST["libelle_element"]."', '".encrypt($_POST["caracteristiques_element"])."', ".$AdressIP.")";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_element_reseau = mysql_insert_id();

		$RedirectFile = $FileName."id_element_reseau=".$id_element_reseau;
	}
	// /ajout
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "<?=$RedirectFile;?>";
//-->
</SCRIPT>
<?
// validation du formulaire
}

if ( $id_element_reseau != "")
{
	$query = "SELECT * FROM ".$TblElementReseau." WHERE id_element_reseau = ".$id_element_reseau;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_element_reseau 			= $data["id_element_reseau"];
		$libelle_element 			= $data["libelle_element"];
		$caracteristiques_element 	= $data["caracteristiques_element"] ? decrypt($data["caracteristiques_element"]) : '';
		$adresse_ip					= $data["adresse_ip"];
		$element_reseau_actif 		= $data["element_reseau_actif"];
		$ArrayIP					= explode(".", $adresse_ip);

		$MsgErr = "";
	}
	else
	{
		$MsgErr = "<div align=\"center\" class=\"BOErr\">Erreur</div>";
	}

	$SousTitreRub = " Modification";
}
else
{
	$SousTitreRub = " Création";
}
?>

<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un élément réseau", "", "ico_new.gif", "Nouvel élément réseau", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Libellé de l'élément</td>
					<td class="TDFormData"><input type="text" name="libelle_element" onchange="change_valeur(this.value,'libelle_comptable');" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$libelle_element;?>" size="53" maxlength="50"></td>
			</tr><tr>
				<td class="TDFormTitre">Caractéristiques <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
				<td class="TDFormData">
                    <textarea cols="40" rows="10" id="caracteristiques_element" name="caracteristiques_element" data-hide class="<?=$ClassForm;?>" <?=$ReadOnly;?>><?=$caracteristiques_element;?></textarea>
                </td>
			</tr><tr>
				<td class="TDFormTitre" nowrap>Adresse IP</td>
				<td class="TDFormData" nowrap>
					<input type="text" name="adresse_ip_1" size="1" style="text-align:center;" maxlength="3" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$ArrayIP[0];?>">
					<input type="text" name="adresse_ip_2" size="1" style="text-align:center;" maxlength="3" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$ArrayIP[1];?>">
					<input type="text" name="adresse_ip_3" size="1" style="text-align:center;" maxlength="3" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$ArrayIP[2];?>">
					<input type="text" name="adresse_ip_4" size="1" style="text-align:center;" maxlength="3" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$ArrayIP[3];?>">
				</td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="element_reseau_actif" value="1"<? if($element_reseau_actif == "1") { ?> checked<? } ?> <?=$Disabled;?> ></td>
			</tr>
		</table>
        <? if ($id_element_reseau) { include 'partials/forms/afficher_cacher_button.php'; } ?>
<?
			if ($ReadOnly == "") { WriteBTNForm(true, $ShortFileName); }
?>
		</form>
<?
// --------------------------------------------- LISTE DES TACHES --------------------------------------------- //
if ($id_element_reseau != "")
{
?>
<table border="0" width="95%" cellspacing="02" cellpadding="02" align="center">
	<tr>
		<form action="<?= $FileName ?>" method="post" name="frmTaches" _onsubmit="return CheckFormTaches()">
		<td valign="top">
<?
			WriteBoxDataBegin("<img src=\"img/ico_tache.gif\" align=\"absmiddle\">&nbsp;Demandes d'intervention", "center");
?>
			<div align="center"><br>
			<input type="button" name="newTache" style="width:260px;" value="Nouvelle demande d'intervention" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='clt_tache.php?id_element_reseau=<?=$id_element_reseau;?>'">
			<br>&nbsp;</div>
<?
			WriteBoxData2Begin("TR_TachesNULL", "&nbsp;Liste des demandes d'intervention", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="01" id="TR_TachesNULL">
				<tr class="TDDataListTitre">
					<td nowrap>N°</td>
					<td nowrap>Demande</td>
					<td nowrap>Description</td>
<?
if ($Log_ClientComplexe == 1)	// on est en mode Admin/User chez le client
{
?>
					<td nowrap>Validée</td>
<?
}
?>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
    $query = "
        SELECT *
        FROM ".$TblDemandeInter."
        WHERE id_element_reseau_fk = ".$id_element_reseau."
        AND id_client_fk = ".$Log_id_client."
        AND (
            id_etat_fk NOT IN (".id_etat_termine.",".id_etat_abandon.",".id_annule_interne.")
            OR id_etat_fk IS NULL
        )
        ORDER BY id_demande_tache DESC
    ";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if ($Log_ClientComplexe == 1)	// on est en mode Admin/User chez le client
		{
			if (is_null($data["validation_adm_client"]) || $data["validation_adm_client"] == 0) { $ImgColor = "&nbsp;"; }
			else { $ImgColor = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Demande validée\">"; }
		}

		if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='clt_tache.php?id_element_reseau=<?=$id_element_reseau;?>&id_demande_tache=<?= $data["id_demande_tache"]; ?>'">
					<td><?= $data["num_tache_client"]; ?></td>
					<td nowrap><?= dateUStoFR($data["date_demande"]); ?></td>
					<td><?= $data["description_tache"]; ?></td>
<?
	if ($Log_ClientComplexe == 1)	// on est en mode Admin/User chez le client
	{
?>
					<td nowrap align="center"><?= $ImgColor; ?></td>
<?
	}
?>
				</tr>
<?
	}
?>
			</table>
<?
			WriteBoxData2End();
			WriteBoxData2Begin("TR_TachesNOTNULL", "&nbsp;Liste des interventions réalisées", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="01" id="TR_TachesNOTNULL">
				<tr class="TDDataListTitre">
					<td nowrap>N°</td>
					<td nowrap>Demande</td>
					<td nowrap>Description</td>
					<td nowrap>Intervenant</td>
					<td nowrap>Réalisation</td>
					<td nowrap>Temps</td>
					<td nowrap>État</td>
				</tr>
<?
    $query = "
        SELECT *
        FROM ".$TblDemandeInter."
        WHERE id_element_reseau_fk = ".$id_element_reseau."
        AND id_client_fk = ".$Log_id_client."
        AND id_etat_fk = ".id_etat_termine."
        ORDER BY id_demande_tache DESC
    ";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		$Intervenant = "&nbsp;";

        $queryIntervention = "
            SELECT * 
            FROM ".$TblIntervention."
            WHERE id_demande_tache_fk = ".$data['id_demande_tache']."
        ";
        $result = mysql_query($queryIntervention) or ERROR(mysql_error()."<br><br>".$queryIntervention);
        $intervention = mysql_fetch_array($result);

        if (isset($intervention[0])) {
            $data["date_realisation"] = $intervention['date_realisation'];

            $queryIntervenants = "
                SELECT * 
                FROM ".$TblInterTache."
                WHERE id_intervention_fk = ".$intervention['id_intervention']."
            ";
            $result = mysql_query($queryIntervenants);
            $intervenants = mysql_fetch_array($result);

            if (isset($intervenants[0]))
            {
                $Intervenant  = GetUnicData($TblIntervenant, "id_intervenant = ".$intervenants[0]['id_intervenant_fk'], "nom");
                $Intervenant .= " ".GetUnicData($TblIntervenant, "id_intervenant = ".$intervenants[0]['id_intervenant_fk'], "prenom");
            }
        }

		if (!is_null($data["id_etat_fk"]))
		{
			$Etat  = GetUnicData($TblListe, "id_liste = ".$data["id_etat_fk"], "libelle");
		}

		$Class = "TDDataListTacheTerminee";
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='clt_tache.php?id_element_reseau=<?=$id_element_reseau;?>&id_demande_tache=<?= $data["id_demande_tache"]; ?>'">
					<td><?= $data["num_tache_client"]; ?></td>
					<td nowrap><?= dateUStoFR($data["date_demande"]); ?></td>
					<td><?= $data["description_tache"]; ?></td>
					<td nowrap><?= $Intervenant; ?></td>
					<td nowrap><?= dateUStoFR($data["date_realisation"]); ?></td>
					<td><?= $data["temps_total"]; ?></td>
					<td><?= $Etat; ?></td>
				</tr>
<?
	}
?>
			</table>
<?
			WriteBoxData2End();
			WriteBoxDataEnd();
?>
		</td>
	</tr>
</table>
<br>
<?
// --------------------------------------------- /LISTE DES TACHES --------------------------------------------- //
}

		WriteBoxData2End();
?>
			<br>
            <?
            if (!isset($_GET['liste_masque']) || (isset($_GET['liste_masque']) && $_GET['liste_masque'] == false)) {
            ?>
                <a href="clt_element_reseau.php?liste_masque=false">
                    <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px">
                    Afficher les données de la liste
                </a>
            <?
            } else {
            ?>
                <a href="clt_element_reseau.php">
                    <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px">
                    Masquer les données de la liste
                </a>
            <?
            }
            ?>

			<table width="100%" border="0" cellspacing="01" cellpadding="0" style="margin-top: 8px">
				<tr class="TDDataListTitre">
					<td nowrap>Libellé</td>
					<td nowrap>Caractéristiques <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
					<td nowrap>Adresse IP</td>
					<td nowrap align="center">Actif</td>
					<td nowrap align="center">Interventions</td>
				</tr>
<?
$query = "SELECT * FROM ".$TblElementReseau.$SQL_WhereClient." ORDER BY element_reseau_actif DESC, libelle_element, id_element_reseau";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_element_reseau'] == $data["id_element_reseau"]){$Class = "TDDataListOver";}
	if (is_null($data["element_reseau_actif"]) || $data["element_reseau_actif"] == 0) { $ImgActif = "&nbsp;"; $Class = "TDDataListInactif"; }
	else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }

?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_element_reseau=<?= $data["id_element_reseau"]; ?>'">
					<td nowrap><?= $data["libelle_element"]; ?></td>
                    <?
                    if (isset($_GET["liste_masque"]) && $_GET["liste_masque"] == true) {
                    ?><td nowrap><?= nl2br($data["caracteristiques_element"] ? decrypt($data["caracteristiques_element"]) : ''); ?></td><?
                    } else {
                    ?><td nowrap>***************</td><?
                    }
                    ?>
					<td nowrap><?= $data["adresse_ip"]; ?></td>
					<td nowrap align="center"><?= $ImgActif; ?></td>
					<td nowrap align="center"><a href="clt_tache.php?id_element_reseau=<?= $data["id_element_reseau"];?>">Demande</a></td>
				</tr>
<?
}
?>
			</table>

		</td>
	</tr>
</table>
<br>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
function CheckForm()
{
	if (frm.libelle_element.value == "")
	{
		alert("Merci de saisir le libellé de l'élément");
		return false;
	}
}
//-->
</SCRIPT>
<script src="js/toggleVisibility.js"></script>

<? include "inc/bas.php"; ?>

