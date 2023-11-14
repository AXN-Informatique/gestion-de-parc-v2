<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Logiciels", "img_titre_logiciel.gif");

$id_logiciel = $_GET["id_logiciel"];

// validation du formulaire
if ($_POST["nom_logiciel"] != "")
{
	if ($_POST["id_editeur_fk"] == "") { $id_editeur_fk = "NULL"; } else { $id_editeur_fk = $_POST["id_editeur_fk"]; }
	// mise à jour
	if ( $id_logiciel != "")
	{
		$query = 	"UPDATE ".$TblLogiciel." SET
					id_editeur_fk = ".$id_editeur_fk.",
					nom_logiciel = '".$_POST["nom_logiciel"]."',
					t08_actif = '".$_POST["t08_actif"]."',
					description = '".$_POST["description"]."'"."
					WHERE id_logiciel = ".$id_logiciel;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblLogiciel." (id_editeur_fk, nom_logiciel, description)
					 VALUES(".$id_editeur_fk.", '".$_POST["nom_logiciel"]."', '".$_POST["description"]."')";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_logiciel = mysql_insert_id();
		
		$RedirectFile = $FileName."id_logiciel=".$id_logiciel;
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

if ( $id_logiciel != "")
{
	$query = "SELECT * FROM ".$TblLogiciel." WHERE id_logiciel = ".$id_logiciel;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_logiciel 	= $data["id_logiciel"];
		$nom_logiciel 	= $data["nom_logiciel"];
		$id_editeur_fk 	= $data["id_editeur_fk"];
		$description 	= $data["description"];
		$t08_actif		= $data["t08_actif"];
		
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
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un logiciel", "", "ico_new.gif", "Nouveau logiciel", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Nom du logiciel</td>
				<td class="TDFormData"><input type="text" name="nom_logiciel" size="53" value="<?=$nom_logiciel;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Éditeur</td>
				<td class="TDFormData">
					<select name="id_editeur_fk">
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'editeur_logiciel' AND t00_actif = '1' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_editeur_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("editeur_logiciel", "frm.id_editeur_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Description</td>
				<td class="TDFormData"><textarea cols="40" rows="10" name="description"><?=$description;?></textarea></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="t08_actif" value="1"<? if($t08_actif == "1") { ?> checked<? } ?>></td>
			</tr>
			
		</table>
		<div align="center">
			<input type="submit" name="submit" value="  Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
			<input type="reset" name="reset" value="   Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
			<input type="button" name="new" value="   Nouveau" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='<?=$ShortFileName;?>'">
			<input type="button" name="modif" value="     Remplacer" class="BTNModifOff" onMouseOver="this.className='BTNModifOver';" onMouseOut="this.className='BTNModifOff';" onclick="popup('modif_logiciel_pop.php?id_logiciel=<?=$id_logiciel;?>&t08_actif=<?=$t08_actif;?>', 'pop_modif_logiciel', 'yes', 450, 400, 'yes', 1)">
		</div>
		</form>
<?
		WriteBoxData2End();
?>
			<br>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Nom logiciel</td>
					<td nowrap>Éditeur</td>
					<td nowrap align="center">Actif</td>
				</tr>
<?
$query = "SELECT * FROM ".$TblLogiciel." LEFT JOIN ".$TblListe." ON id_editeur_fk = id_liste ORDER BY nom_logiciel";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($id_logiciel == $data["id_logiciel"]){$Class = "TDDataListOver";}
	if (is_null($data["t08_actif"]) || $data["t08_actif"] == 0 ) { $ImgActif = "&nbsp;";}
	else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_logiciel=<?= $data["id_logiciel"]; ?>'">
					<td nowrap><?= $data["nom_logiciel"]; ?></td>
					<td nowrap><?= $data["libelle"]; ?></td>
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
	if (frm.nom_logiciel.value == "")
	{
		alert("Merci de saisir le nom du logiciel");
		return false;
	}
}
//-->
</SCRIPT>

<? include "inc/bas.php"; ?>
