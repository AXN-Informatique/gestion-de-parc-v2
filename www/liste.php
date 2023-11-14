<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Données génériques", "img_titre_liste.gif");

$id_liste = $_GET["id_liste"];

// validation du formulaire
if ($_POST["famille"] != "")
{
	if ($_POST["famille"] == "") { $famille = "NULL"; } else { $famille = $_POST["famille"]; }
	// mise à jour
	if ( $id_liste != "")
	{
		$query = 	"UPDATE ".$TblListe." SET famille = '".$famille."', libelle = '".$_POST["libelle"]."', t00_actif = '".$_POST["t00_actif"]."', ordre = ".$_POST["ordre"]. 
					" WHERE id_liste = ".$id_liste;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblListe." (famille, libelle, ordre)
					 VALUES('".$famille."', '".$_POST["libelle"]."', ".$_POST["ordre"].")";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_liste = mysql_insert_id();
		
		$RedirectFile = $FileName."id_liste=".$id_liste;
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

if ( $id_liste != "")
{
	$query = "SELECT * FROM ".$TblListe." WHERE id_liste = ".$id_liste;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_liste 	= $data["id_liste"];
		$famille 	= $data["famille"];
		$libelle 	= $data["libelle"];
		$ordre 		= $data["ordre"];
		$t00_actif	= $data["t00_actif"];
		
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
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'une donnée générique", "", "ico_new.gif", "Nouvelle donnée", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Famille</td>
				<td class="TDFormData">
					<select name="famille">
						<option value="">Aucune</option>
<?
$query = "SELECT DISTINCT(famille) FROM ".$TblListe." ORDER BY famille";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if (strtolower($data["famille"]) == strtolower($famille)) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["famille"]; ?>"<?=$Selected;?>><?= $data["famille"]; ?></option>
<?
}
?>
					</select>
				</td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Libellé</td>
				<td class="TDFormData"><input type="text" name="libelle" size="40" value="<?= $libelle ?>" maxlength="255"></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Ordre</td>
				<td class="TDFormData"><input type="text" name="ordre" size="2" style="text-align:right;" value="<?= $ordre ?>"></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="t00_actif" value="1"<? if($t00_actif == "1") { ?> checked<? } ?>></td>
			</tr>
		</table>
		<!-- <table border="0" cellspacing="0" cellpadding="0" align="center">
			<tr>
				<td class="BTNValidOff" onMouseOver="this.className='BTNValidOver';frm.img_btn_1.src='img/ico_flecheD1.gif';" onMouseOut="this.className='BTNValidOff';frm.img_btn_1.src='img/ico_flecheD2.gif';" onclick="frm.submit()"><img src="img/ico_flecheD2.gif" align="absmiddle" name="img_btn_1">&nbsp;Enregistrer</td>
				<td>&nbsp;</td>
				<td class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';frm.img_btn_2.src='img/ico_flecheD2.gif';" onMouseOut="this.className='BTNAnnulOff';frm.img_btn_2.src='img/ico_flecheD1.gif';" onclick="frm.reset()"><img src="img/ico_flecheD1.gif" align="absmiddle" name="img_btn_2">&nbsp;Annuler</td>
			</tr>
		</table>
		<br> -->
<?
			WriteBTNForm(true, $ShortFileName);
?>
		</form>
<?
		WriteBoxData2End();
?>
			<br>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Famille</td>
					<td nowrap>Libellé</td>
					<td align="right">Ordre</td>
					<td nowrap align="center">Actif</td>					
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
$query = "SELECT * FROM ".$TblListe." ORDER BY famille, ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_liste'] == $data["id_liste"]){$Class = "TDDataListOver";}
	if (is_null($data["t00_actif"]) || $data["t00_actif"] == 0) { $ImgActif = "&nbsp;";}
	else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_liste=<?= $data["id_liste"]; ?>'">
					<td nowrap><?= $data["famille"]; ?></td>
					<td nowrap><?= $data["libelle"]; ?></td>
					<td align="right"><?= $data["ordre"]; ?></td>
					<td nowrap align="center"><?= $ImgActif; ?></td>
					<!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_liste=<?= $data["id_liste"]; ?>'"></td> -->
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
	if (frm.famille.value == "")
	{
		alert("Merci de choisir la famille de liste");
		return false;
	}
	if (frm.libelle.value == "")
	{
		alert("Merci de saisir le libelle de liste");
		return false;
	}
	if (frm.ordre.value == "")
	{
		frm.ordre.value = 0;
	}
}
//-->
</SCRIPT>

<? include "inc/bas.php"; ?>

