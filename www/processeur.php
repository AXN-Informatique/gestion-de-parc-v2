<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Processeurs", "img_titre_processeur.gif");

$id_processeur = $_GET["id_processeur"];

// validation du formulaire
if ($_POST["nom_processeur"] != "")
{
	// mise à jour
	if ( $id_processeur != "")
	{
		$query = 	"UPDATE ".$TblProcesseur." SET nom_processeur = '".$_POST["nom_processeur"]."', t04_actif = '".$_POST["t04_actif"]."', compatible_windows_11 = '".$_POST["compatible_windows_11"]."'".
					" WHERE id_processeur = ".$id_processeur;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblProcesseur." (nom_processeur)
					 VALUES('".$_POST["nom_processeur"]."')";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_processeur = mysql_insert_id();
		
		$RedirectFile = $FileName."id_processeur=".$id_processeur;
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

if ( $id_processeur != "")
{
	$query = "SELECT * FROM ".$TblProcesseur." WHERE id_processeur = ".$id_processeur;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_processeur 	= $data["id_processeur"];
		$nom_processeur 	= $data["nom_processeur"];
		$t04_actif          = $data["t04_actif"];
		$compatible_windows_11 = $data["compatible_windows_11"];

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
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un processeur", "", "ico_new.gif", "Nouveau processeur", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Nom du processeur</td>
				<td class="TDFormData"><input type="text" name="nom_processeur" size="53" value="<?=$nom_processeur;?>"></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="t04_actif" value="1"<? if($t04_actif == "1") { ?> checked<? } ?>></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Compatible Windows 11</td>
				<td class="TDFormData"><input type="checkbox" name="compatible_windows_11" value="1"<? if($compatible_windows_11 == "1") { ?> checked<? } ?>></td>
			</tr>
		</table>
		<div align="center">
			<input type="submit" name="submit" value="  Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
			<input type="reset" name="reset" value="   Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
			<input type="button" name="new" value="   Nouveau" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='<?=$ShortFileName;?>'">
			<input type="button" name="modif" value="     Remplacer" class="BTNModifOff" onMouseOver="this.className='BTNModifOver';" onMouseOut="this.className='BTNModifOff';" onclick="popup('modif_processeur_pop.php?id_processeur=<?=$id_processeur;?>&t04_actif=<?=$t04_actif;?>', 'modif_processeur_pop', 'yes', 450, 400, 'yes', 1)">
		</div>
		</form>
<?
		WriteBoxData2End();
?>
			<br>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Nom processeur</td>
					<td nowrap align="center">Compatible Windows 11</td>
					<td nowrap align="center">Actif</td>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
$query = "SELECT * FROM ".$TblProcesseur." ORDER BY nom_processeur";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_processeur'] == $data["id_processeur"]){$Class = "TDDataListOver";}
    if (is_null($data["compatible_windows_11"]) || $data["compatible_windows_11"] == 0) { $ImgCompatibleWindows = "&nbsp;"; }
    else { $ImgCompatibleWindows = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
	if (is_null($data["t04_actif"]) || $data["t04_actif"] == 0) { $ImgActif = "&nbsp;"; }
	else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_processeur=<?= $data["id_processeur"]; ?>'">
					<td nowrap><?= $data["nom_processeur"]; ?></td>
					<td nowrap align="center"><?= $ImgCompatibleWindows; ?></td>
					<td nowrap align="center"><?= $ImgActif; ?></td>
					<!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_processeur=<?= $data["id_processeur"]; ?>'"></td> -->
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
	if (frm.nom_processeur.value == "")
	{
		alert("Merci de saisir le nom du processeur");
		return false;
	}
}
//-->
</SCRIPT>

<? include "inc/bas.php"; ?>

