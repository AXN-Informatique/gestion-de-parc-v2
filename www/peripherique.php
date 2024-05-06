<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Périphériques", "img_titre_peripherique.gif");

$id_peripherique = $_GET["id_peripherique"];

// validation du formulaire
if ($_POST["submit"] != "")
{
	if ($_POST["id_marque_peripherique_fk"] == "") { $id_marque_peripherique_fk = "NULL"; } else { $id_marque_peripherique_fk = $_POST["id_marque_peripherique_fk"]; }
	if ($_POST["id_type_peripherique_fk"] 	== "") { $id_type_peripherique_fk 	= "NULL"; } else { $id_type_peripherique_fk 	= $_POST["id_type_peripherique_fk"]; }
	// mise à jour
	if ( $id_peripherique != "")
	{
		$query = 	"UPDATE ".$TblPeripherique." SET id_marque_peripherique_fk = ".$id_marque_peripherique_fk.", id_type_peripherique_fk = ".$id_type_peripherique_fk.", caracteristiques_peripherique = '".$_POST["caracteristiques_peripherique"]."', t13_actif = '".$_POST["t13_actif"]."'". 
					" WHERE id_peripherique = ".$id_peripherique;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblPeripherique." (id_marque_peripherique_fk, id_type_peripherique_fk, caracteristiques_peripherique)
					 VALUES(".$id_marque_peripherique_fk.", ".$id_type_peripherique_fk.", '".$_POST["caracteristiques_peripherique"]."')";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_peripherique = mysql_insert_id();
		
		$RedirectFile = $FileName."id_peripherique=".$id_peripherique;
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

if ( $id_peripherique != "")
{
	$query = "SELECT * FROM ".$TblPeripherique." WHERE id_peripherique = ".$id_peripherique;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_peripherique 				= $data["id_peripherique"];
		$id_marque_peripherique_fk		= $data["id_marque_peripherique_fk"];
		$id_type_peripherique_fk 		= $data["id_type_peripherique_fk"];
		$caracteristiques_peripherique 	= $data["caracteristiques_peripherique"];
		$t13_actif						= $data["t13_actif"];
		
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
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un périphérique", "", "ico_new.gif", "Nouveau périphérique", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="50%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Marque</td>
				<td class="TDFormData">
					<select name="id_marque_peripherique_fk">
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'marque' AND t00_actif = '1' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_marque_peripherique_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("marque", "frm.id_marque_peripherique_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">Type</td>
				<td class="TDFormData">
					<select name="id_type_peripherique_fk">
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'type_peripherique' AND t00_actif = '1' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_type_peripherique_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("type_peripherique", "frm.id_type_peripherique_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Caractéristiques</td>
				<td class="TDFormData"><textarea cols="40" rows="10" name="caracteristiques_peripherique"><?=$caracteristiques_peripherique;?></textarea></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="t13_actif" value="1"<? if($t13_actif == "1") { ?> checked<? } ?>></td>
			</tr>
		</table>
		<div align="center">
			<input type="submit" name="submit" value="  Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
			<input type="reset" name="reset" value="   Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
			<input type="button" name="new" value="   Nouveau" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='<?=$ShortFileName;?>'">
			<input type="button" name="modif" value="     Remplacer" class="BTNModifOff" onMouseOver="this.className='BTNModifOver';" onMouseOut="this.className='BTNModifOff';" onclick="popup('modif_peripherique_pop.php?id_peripherique=<?=$id_peripherique;?>&t13_actif=<?=$t13_actif;?>', 'modif_peripherique_pop', 'yes', 450, 400, 'yes', 1)">
		</div>
		</form>
<?
		WriteBoxData2End();
?>
			<br>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Marque</td>
					<td nowrap>Type</td>
					<td nowrap align="center">Actif</td>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
$query = "SELECT * FROM ".$TblPeripherique." ORDER BY id_marque_peripherique_fk";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	$Marque = GetUnicData($TblListe, "id_liste = ".$data["id_marque_peripherique_fk"], "libelle");
	
	if ($data["id_type_peripherique_fk"]) {
		$Type 	= GetUnicData($TblListe, "id_liste = ".$data["id_type_peripherique_fk"], "libelle");
	} else {
		$Type 	= '';
	}
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_peripherique'] == $data["id_peripherique"]){$Class = "TDDataListOver";}
	if (is_null($data["t13_actif"]) || $data["t13_actif"] == 0) { $ImgActif = "&nbsp;"; }
	else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_peripherique=<?= $data["id_peripherique"]; ?>'">
					<td nowrap><?= $Marque; ?></td>
					<td nowrap><?= $Type; ?></td>
					<td nowrap align="center"><?= $ImgActif; ?></td>
					<!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_peripherique=<?= $data["id_peripherique"]; ?>'"></td> -->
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
	if (frm.id_marque_peripherique_fk.value == "")
	{
		alert("Merci de choisir la marque du périphérique");
		return false;
	}
}
//-->
</SCRIPT>

<? include "inc/bas.php"; ?>

