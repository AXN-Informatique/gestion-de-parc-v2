<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Écrans", "img_titre_ecran.gif");

$id_ecran = $_GET["id_ecran"];

// validation du formulaire
if ($_POST["id_marque_ecran_fk"] != "")
{
	if ($_POST["id_marque_ecran_fk"] == "") { $id_marque_ecran_fk = "NULL"; } else { $id_marque_ecran_fk = $_POST["id_marque_ecran_fk"]; }
	// mise à jour
	if ( $id_ecran != "")
	{
		$query = 	"UPDATE ".$TblEcran." SET id_marque_ecran_fk = ".$id_marque_ecran_fk.", modele_ecran = '".$_POST["modele_ecran"]."', taille_ecran = '".$_POST["taille_ecran"]."', t09_actif = '".$_POST["t09_actif"]."'". 
					" WHERE id_ecran = ".$id_ecran;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblEcran." (id_marque_ecran_fk, modele_ecran, taille_ecran)
					 VALUES(".$id_marque_ecran_fk.", '".$_POST["modele_ecran"]."', '".$_POST["taille_ecran"]."')";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_ecran = mysql_insert_id();
		
		$RedirectFile = $FileName."id_ecran=".$id_ecran;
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

if ( $id_ecran != "")
{
	$query = "SELECT * FROM ".$TblEcran." WHERE id_ecran = ".$id_ecran;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_ecran 			= $data["id_ecran"];
		$id_marque_ecran_fk	= $data["id_marque_ecran_fk"];
		$modele_ecran 		= $data["modele_ecran"];
		$taille_ecran 		= $data["taille_ecran"];
		$t09_actif			= $data["t09_actif"];
		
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
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un écran", "", "ico_new.gif", "Nouvel écran", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="50%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Marque</td>
				<td class="TDFormData">
					<select name="id_marque_ecran_fk">
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'marque' AND t00_actif = '1' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_marque_ecran_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("marque", "frm.id_marque_ecran_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">Modèle</td>
				<td class="TDFormData"><input type="text" name="modele_ecran" size="10" value="<?=$modele_ecran;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Taille</td>
				<td class="TDFormData"><input type="text" name="taille_ecran" size="10" style="text-align:right;" value="<?=$taille_ecran;?>"> pouces</td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="t09_actif" value="1"<? if($t09_actif == "1") { ?> checked<? } ?>></td>
			</tr>
		</table>
		<div align="center">
			<input type="submit" name="submit" value="  Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
			<input type="reset" name="reset" value="   Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
			<input type="button" name="new" value="   Nouveau" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='<?=$ShortFileName;?>'">
			<input type="button" name="modif" value="     Remplacer" class="BTNModifOff" onMouseOver="this.className='BTNModifOver';" onMouseOut="this.className='BTNModifOff';" onclick="popup('modif_ecran_pop.php?id_ecran=<?=$id_ecran;?>&t09_actif=<?=$t09_actif;?>', 'modif_ecran_pop', 'yes', 450, 400, 'yes', 1)">
		</div>
		</form>
<?
		WriteBoxData2End();
?>
			<br>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Marque</td>
					<td nowrap>Modèle</td>
					<td nowrap>Taille</td>
					<td nowrap align="center">Actif</td>
				</tr>
<?
$query =
"SELECT DISTINCT id_ecran, libelle, modele_ecran, taille_ecran, t09_actif
FROM ".$TblEcran."
LEFT JOIN ".$TblListe."
ON id_liste = id_marque_ecran_fk
ORDER BY libelle, modele_ecran";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_ecran'] == $data["id_ecran"]){$Class = "TDDataListOver";}
	if (is_null($data["t09_actif"]) || $data["t09_actif"] == 0) { $ImgActif = "&nbsp;"; }
	else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_ecran=<?= $data["id_ecran"]; ?>'">
					<td nowrap><?= $data["libelle"]; ?></td>
					<td nowrap><?= $data["modele_ecran"]; ?></td>
					<td nowrap align="right"><?= $data["taille_ecran"]; ?></td>
					<td nowrap align="center"><?= $ImgActif; ?></td>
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
	if (frm.id_marque_ecran_fk.value == "")
	{
		alert("Merci de choisir la marque de l'écran");
		return false;
	}
}
//-->
</SCRIPT>

<? include "inc/bas.php"; ?>

