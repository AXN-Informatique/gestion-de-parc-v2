<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Modèles de postes", "img_titre_poste.gif");

$id_poste_modele = $_GET["id_poste_modele"];

// validation du formulaire
if ($_POST["id_marque_fk"] != "")
{
	if ($_POST["id_marque_fk"] 		== "") { $id_marque_fk 		= "NULL"; } else { $id_marque_fk 		= $_POST["id_marque_fk"]; 		}
	if ($_POST["id_type_poste_fk"] 	== "") { $id_type_poste_fk 	= "NULL"; } else { $id_type_poste_fk 	= $_POST["id_type_poste_fk"]; 	}
	// mise à jour
	if ( $id_poste_modele != "")
	{
		$query = 	"UPDATE ".$TblPosteModel." SET id_marque_fk = ".$id_marque_fk.", id_type_poste_fk = ".$id_type_poste_fk.", ". 
					" modele_poste = '".$_POST["modele_poste"]."', t14_actif = '".$_POST["t14_actif"]."'".  
					" WHERE id_poste_modele = ".$id_poste_modele;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblPosteModel." (id_marque_fk, id_type_poste_fk, modele_poste)
					 VALUES(".$id_marque_fk.", ".$id_type_poste_fk.", '".$_POST["modele_poste"]."')";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_poste_modele = mysql_insert_id();
		
		$RedirectFile = $FileName."id_poste_modele=".$id_poste_modele;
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

if ( $id_poste_modele != "")
{
	$query = "SELECT * FROM ".$TblPosteModel." WHERE id_poste_modele = ".$id_poste_modele;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_poste_modele	= $data["id_poste_modele"];
		$id_marque_fk		= $data["id_marque_fk"];
		$id_type_poste_fk	= $data["id_type_poste_fk"];
		$modele_poste 		= $data["modele_poste"];
		$t14_actif			= $data["t14_actif"];
		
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
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un modèle de poste", "", "ico_new.gif", "Nouveau modèle de poste", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="50%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Marque</td>
				<td class="TDFormData">
					<select name="id_marque_fk">
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'marque' AND t00_actif = '1' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_marque_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("marque", "frm.id_marque_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">Type de poste</td>
				<td class="TDFormData">
					<select name="id_type_poste_fk">
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'type_poste' AND t00_actif = '1' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_type_poste_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("type_poste", "frm.id_type_poste_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">Modèle</td>
				<td class="TDFormData"><input type="text" name="modele_poste" size="26" value="<?=$modele_poste;?>"></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="t14_actif" value="1"<? if($t14_actif == "1") { ?> checked<? } ?>></td>
			</tr>
		</table>
		<div align="center">
			<input type="submit" name="submit" value="  Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
			<input type="reset" name="reset" value="   Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
			<input type="button" name="new" value="   Nouveau" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='<?=$ShortFileName;?>'">
			<input type="button" name="modif" value="     Remplacer" class="BTNModifOff" onMouseOver="this.className='BTNModifOver';" onMouseOut="this.className='BTNModifOff';" onclick="popup('modif_poste_pop.php?id_poste_modele=<?=$id_poste_modele;?>&t14_actif=<?=$t14_actif;?>', 'modif_poste_pop', 'yes', 450, 400, 'yes', 1)">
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
					<td nowrap>Modèle</td>
					<td nowrap align="center">Actif</td>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
$query = //"SELECT * FROM ".$TblPosteModel." ORDER BY id_type_poste_fk, id_marque_fk, modele_poste";
"SELECT DISTINCT id_poste_modele, modele_poste, TblMarque.libelle AS marque, TblType.libelle AS type, t14_actif
FROM ".$TblPosteModel."
LEFT JOIN ".$TblListe." TblMarque
ON TblMarque.id_liste = id_marque_fk
LEFT JOIN ".$TblListe." TblType
ON TblType.id_liste = id_type_poste_fk
ORDER BY TblMarque.libelle , TblType.libelle, modele_poste";

$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	//if (!is_null($data["id_marque_fk"])) 	{ $Marque 	= GetUnicData($TblListe, "id_liste = ".$data["id_marque_fk"], "libelle"); }
	//if (!is_null($data["id_type_poste_fk"])) { $Type 	= GetUnicData($TblListe, "id_liste = ".$data["id_type_poste_fk"], "libelle"); }
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_poste_modele'] == $data["id_poste_modele"]){$Class = "TDDataListOver";}
	if (is_null($data["t14_actif"]) || $data["t14_actif"] == 0) { $ImgActif = "&nbsp;"; }
	else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_poste_modele=<?= $data["id_poste_modele"]; ?>'">
					<td nowrap><?= $data["marque"]; ?></td>
					<td nowrap><?= $data["type"]; ?></td>
					<td nowrap><?= $data["modele_poste"]; ?></td>
					<td nowrap align="center"><?= $ImgActif; ?></td>
					<!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_poste_modele=<?= $data["id_poste_modele"]; ?>'"></td> -->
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
	if (frm.id_marque_fk.value == "")
	{
		alert("Merci de choisir la marque du poste");
		return false;
	}
}
//-->
</SCRIPT>

<? include "inc/bas.php"; ?>

