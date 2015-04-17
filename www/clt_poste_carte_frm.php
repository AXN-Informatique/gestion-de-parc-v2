<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_poste = $_GET["id_poste"];

$NomPoste 	= GetUnicData($TblPoste, "id_poste = ".$id_poste, "nom_poste");
WriteTitrePage("Cartes réseaux du poste : ".$NomPoste, "img_titre_carte.gif");

// validation du formulaire
if ($_POST["submit"] != "")
{
$query = "SELECT * FROM ".$TblCarte;
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($_POST[$data["id_carte"]] != "")
	{
		//echo "<br>".$data["id_carte"]." reçu";
		if (GetRecordCount($TblPosteCarte, "id_poste_fk = ".$id_poste." AND id_carte_fk = ".$data["id_carte"]) == 0)
		{
			$query = 	"INSERT INTO ".$TblPosteCarte." (id_poste_fk, id_carte_fk)
						 VALUES(".$id_poste.", ".$data["id_carte"].")";
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
	}
	else
	{
		//echo "<br>".$data["id_carte"]." non reçu";
		$query = 	"DELETE FROM ".$TblPosteCarte." WHERE id_poste_fk = ".$id_poste." AND id_carte_fk = ".$data["id_carte"];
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
		WriteBoxData2Begin("", "&nbsp;Liste des cartes installées sur le poste", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Nom</td>
					<td nowrap>Débit</td>
					<td nowrap align="center"><img src="img/ico_checkbox_titre.gif" alt="" border="0"></td>
				</tr>
<?
$query = "SELECT * FROM ".$TblCarte." ORDER BY nom_carte";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if (GetRecordCount($TblPosteCarte, "id_poste_fk = ".$id_poste." AND id_carte_fk = ".$data["id_carte"]) > 0) { $Checked = " checked"; }
	else { $Checked = ""; }
	if ($data["t05_actif"] == 1  || ($data["t05_actif"] == '0' && $Checked == " checked")){
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'">
					<td nowrap><?= $data["nom_carte"]; ?></td>
					<td nowrap><?= $data["debit_carte"]; ?></td>
					<td nowrap align="center"><input name="<?= $data["id_carte"]; ?>" type="checkbox" value="<?= $data["id_carte"]; ?>"<?=$Checked;?>></td>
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
if ($_POST["nom_carte"] != "")
{
	$query = 	"INSERT INTO ".$TblCarte." (nom_carte, debit_carte)
				 VALUES('".$_POST["nom_carte"]."', '".$_POST["debit_carte"]."')";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$id_carte = mysql_insert_id();
	
	$RedirectFile = $FileName."&id_carte=".$id_carte;
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "<?=$RedirectFile;?>";
//-->
</SCRIPT>
<?
// validation du formulaire
}
		WriteBoxData2Begin("", "&nbsp;Ajout d'une carte", "", "", "", "");
?>
<form action="<?= $FileName ?>" method="post" name="frmAdd" onsubmit="return CheckForm()">
<table width="100%" border="0" cellspacing="02" cellpadding="0">
	<tr>
		<td class="TDFormTitre">Nom de la carte</td>
		<td class="TDFormData"><input type="text" name="nom_carte" size="53" value="<?=$nom_carte;?>"></td>
	</tr><tr>
		<td class="TDFormTitre">Débit de la carte</td>
		<td class="TDFormData"><input type="text" name="debit_carte" size="10" value="<?=$debit_carte;?>"></td>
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
	if (frmAdd.nom_carte.value == "")
	{
		alert("Merci de saisir le nom de la carte");
		return false;
	}
}
//-->
</SCRIPT>
<?
		WriteBoxData2End();
?>

<? include "inc/bas_pop.php"; ?>

