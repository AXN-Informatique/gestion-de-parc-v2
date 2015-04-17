<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_poste = $_GET["id_poste"];

$NomPoste 	= GetUnicData($TblPoste, "id_poste = ".$id_poste, "nom_poste");
WriteTitrePage("Utilisateurs du poste : ".$NomPoste, "img_titre_peripherique.gif");

// validation du formulaire
if ($_POST["submit"] != "")
{
$query = "SELECT * FROM ".$TblPeripherique;
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($_POST[$data["id_peripherique"]] != "")
	{
		//echo "<br>".$data["id_peripherique"]." reçu";
		if (GetRecordCount($TblPostePeriph, "id_poste_fk = ".$id_poste." AND id_peripherique_fk = ".$data["id_peripherique"]) == 0)
		{
			$query = 	"INSERT INTO ".$TblPostePeriph." (id_poste_fk, id_peripherique_fk)
						 VALUES(".$id_poste.", ".$data["id_peripherique"].")";
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
	}
	else
	{
		//echo "<br>".$data["id_peripherique"]." non reçu";
		$query = 	"DELETE FROM ".$TblPostePeriph." WHERE id_poste_fk = ".$id_poste." AND id_peripherique_fk = ".$data["id_peripherique"];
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
		WriteBoxData2Begin("", "&nbsp;Liste des périphériques installés sur le poste", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Marque</td>
					<td nowrap>Type</td>
					<td nowrap align="center"><img src="img/ico_checkbox_titre.gif" alt="" border="0"></td>
				</tr>
<?
$query = "SELECT * FROM ".$TblPeripherique." ORDER BY id_marque_peripherique_fk";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if (GetRecordCount($TblPostePeriph, "id_poste_fk = ".$id_poste." AND id_peripherique_fk = ".$data["id_peripherique"]) > 0) { $Checked = " checked"; }
	else { $Checked = ""; }
	$Marque = GetUnicData($TblListe, "id_liste = ".$data["id_marque_peripherique_fk"], "libelle");
	
	if ($data["id_type_peripherique_fk"]) {
		$Type 	= GetUnicData($TblListe, "id_liste = ".$data["id_type_peripherique_fk"], "libelle");
	} else {
		$Type 	= '';
	}
	
	if ($data["t13_actif"] == 1  || ($data["t13_actif"] == '0' && $Checked == " checked")){
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'">
					<td nowrap><?= $Marque; ?></td>
					<td nowrap><?= $Type; ?></td>
					<td nowrap align="center"><input name="<?= $data["id_peripherique"]; ?>" type="checkbox" value="<?= $data["id_peripherique"]; ?>"<?=$Checked;?>></td>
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
if ($_POST["submitAdd"] != "")
{
	if ($_POST["id_marque_peripherique_fk"] == "") { $id_marque_peripherique_fk = "NULL"; } else { $id_marque_peripherique_fk = $_POST["id_marque_peripherique_fk"]; }
	if ($_POST["id_type_peripherique_fk"] 	== "") { $id_type_peripherique_fk 	= "NULL"; } else { $id_type_peripherique_fk 	= $_POST["id_type_peripherique_fk"]; }
	$query = 	"INSERT INTO ".$TblPeripherique." (id_marque_peripherique_fk, id_type_peripherique_fk, caracteristiques_peripherique)
				 VALUES(".$id_marque_peripherique_fk.", ".$id_type_peripherique_fk.", '".$_POST["caracteristiques_peripherique"]."')";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$id_peripherique = mysql_insert_id();
	
	$RedirectFile = $FileName."&id_peripherique=".$id_peripherique;
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "<?=$RedirectFile;?>";
//-->
</SCRIPT>
<?
// validation du formulaire
}
		WriteBoxData2Begin("", "&nbsp;Ajout d'un périphérique", "", "", "", "");
?>
<form action="<?= $FileName ?>" method="post" name="frmAdd" onsubmit="return CheckForm()">
<table width="50%" border="0" cellspacing="02" cellpadding="0">
	<tr>
		<td class="TDFormTitre">Marque</td>
		<td class="TDFormData">
			<select name="id_marque_peripherique_fk">
				<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'marque' ORDER BY ordre, libelle";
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
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'type_peripherique' ORDER BY ordre, libelle";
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
	</tr>
</table>
<?
WriteBTNForm2Pop();
?>
</form>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
function CheckForm()
{
	if (frmAdd.id_marque_peripherique_fk.value == "")
	{
		alert("Merci de choisir la marque du périphérique");
		return false;
	}
}
//-->
</SCRIPT>
<?
		WriteBoxData2End();
?>

<? include "inc/bas_pop.php"; ?>

