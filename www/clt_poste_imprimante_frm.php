<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_poste = $_GET["id_poste"];

$NomPoste 	= GetUnicData($TblPoste, "id_poste = ".$id_poste, "nom_poste");
WriteTitrePage("Imprimantes sur le poste : ".$NomPoste, "img_titre_modele_imprimante.gif");

// validation du formulaire
if ($_POST["submit"] != "")
{
$query = "SELECT * FROM ".$TblCLTImprim.$SQL_WhereClient;
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($_POST[$data["id_imprimante"]] != "")
	{
		if ($_POST["locale_".$data["id_imprimante"]] != "") { $locale = "1"; } else { $locale = "0"; }
		//echo "<br>".$data["id_imprimante"]." reçu";
		if (GetRecordCount($TblPosteImprim, "id_poste_fk = ".$id_poste." AND id_imprimante_fk = ".$data["id_imprimante"]) == 0)
		{
			$query = 	"INSERT INTO ".$TblPosteImprim." (id_poste_fk, id_imprimante_fk, locale)
						 VALUES(".$id_poste.", ".$data["id_imprimante"].", ".$locale.")";
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
		else
		{
			$query = 	"UPDATE ".$TblPosteImprim." SET locale = $locale 
						 WHERE id_poste_fk = ".$id_poste." AND id_imprimante_fk = ".$data["id_imprimante"];
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
	}
	else
	{
		//echo "<br>".$data["id_imprimante"]." non reçu";
		$query = 	"DELETE FROM ".$TblPosteImprim." WHERE id_poste_fk = ".$id_poste." AND id_imprimante_fk = ".$data["id_imprimante"];
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	}
}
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

<form action="<?= $FileName ?>" method="post" name="frm">
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
		WriteBoxData2Begin("", "&nbsp;Liste des imprimantes installées sur le poste", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Nom imprimante</td>
					<td nowrap>Marque</td>
					<td nowrap>Modèle</td>
					<td nowrap>Locale</td>
					<td nowrap>Chemin réseau</td>
					<td nowrap align="center"><img src="img/ico_checkbox_titre.gif" alt="" border="0"></td>
				</tr>
<?
$query = "SELECT * FROM ".$TblCLTImprim." LEFT JOIN ".$TblImprimModel." ON id_imprimante_modele = id_imprimante_modele_fk LEFT JOIN ".$TblListe." ON id_liste = id_marque_imprimante_fk ".$SQL_WhereClient." ORDER BY nom_imprimante";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	$CheckedLocale = "";
	if (GetRecordCount($TblPosteImprim, "id_poste_fk = ".$id_poste." AND id_imprimante_fk = ".$data["id_imprimante"]) > 0)
	{
		$Checked = " checked";
		if (GetUnicData($TblPosteImprim, "id_poste_fk = ".$id_poste." AND id_imprimante_fk = ".$data["id_imprimante"], "locale") == 1) { $CheckedLocale = " checked"; }
	}
	else { $Checked = ""; }
	
	if ($data["t10_actif"] == 1  || ($data["t10_actif"] == '0' && $Checked == " checked")){ 
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'">
					<td nowrap><?= $data["nom_imprimante"]; ?></td>
					<td nowrap><?= $data["libelle"]; ?></td>
					<td nowrap><?= $data["modele_imprimante"]; ?></td>
					<td nowrap align="center"><input name="locale_<?= $data["id_imprimante"]; ?>" type="checkbox" value="<?= $data["id_imprimante"]; ?>"<?=$CheckedLocale;?>></td>
					<td nowrap><?= $data["chemin_reseau"]; ?></td>
					<td nowrap align="center"><input name="<?= $data["id_imprimante"]; ?>" type="checkbox" value="<?= $data["id_imprimante"]; ?>"<?=$Checked;?>></td>
				</tr>
<?
	}
}
?>
			</table>

		</td>
	</tr>
</table>
<br>
<?
WriteBTNFormPop($ShortFileName);
?>
</form>

<?
// validation du formulaire
if ($_POST["nom_imprimante"] != "")
{
	if ($_POST["id_imprimante_modele_fk"] == "") { $id_imprimante_modele_fk = "NULL"; } else { $id_imprimante_modele_fk = $_POST["id_imprimante_modele_fk"]; }
	$query = 	"INSERT INTO ".$TblCLTImprim." (id_client_fk, nom_imprimante, id_imprimante_modele_fk, chemin_reseau)
				 VALUES(".$Log_id_client.", '".$_POST["nom_imprimante"]."', ".$id_imprimante_modele_fk.", '".$_POST["chemin_reseau"]."')";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$id_imprimante = mysql_insert_id();
	
	$RedirectFile = $FileName."&id_imprimante=".$id_imprimante;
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

<?
		WriteBoxData2Begin("", "&nbsp;Ajout d'une imprimante", "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frmAdd" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Nom imprimante</td>
				<td class="TDFormData"><input type="text" name="nom_imprimante" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$nom_imprimante;?>" size="53" maxlength="50"></td>
			</tr><tr>
				<td class="TDFormTitre">Modèle</td>
				<td class="TDFormData">
					<select name="id_imprimante_modele_fk" class="<?=$ClassForm;?>" <?=$Disabled;?>>
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblImprimModel." ORDER BY id_marque_imprimante_fk, modele_imprimante";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if (!is_null($data["id_marque_imprimante_fk"])) { $Marque = GetUnicData($TblListe, "id_liste = ".$data["id_marque_imprimante_fk"], "libelle"); 	} else { $Marque = ""; }
	if ($data["id_imprimante_modele"] == $id_imprimante_modele_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_imprimante_modele"]; ?>"<?=$Selected;?>><?= $Marque." ".$data["modele_imprimante"]; ?></option>
<?
}
?>
					</select><?=WriteIcoPopAddToCommon("modele_imprimante_pop.php", 400, 220);?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">Chemin réseau</td>
				<td class="TDFormData"><input type="text" name="chemin_reseau" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$chemin_reseau;?>" maxlength="50"></td>
			</tr>
		</table>
<?
			WriteBTNForm2Pop();
?>
		</form>
<?
		WriteBoxData2End();
?>

<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
function CheckForm()
{
	if (frmAdd.nom_imprimante.value == "")
	{
		alert("Merci de saisir le nom de l'imprimante");
		return false;
	}
}
//-->
</SCRIPT>

<? include "inc/bas_pop.php"; ?>

