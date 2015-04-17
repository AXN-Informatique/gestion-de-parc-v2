<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$famille 	= $_GET["famille"];
$ListName 	= $_GET["ListName"];

if ($famille == "" || $ListName == "")
{
	ERROR("Paramètre manquant.<br>Famille = ".$famille."<br>ListName = ".$ListName);
}

WriteTitrePage("Famille : ".$famille, "img_titre_liste.gif");

// validation du formulaire
if ($_POST["submit"] != "")
{
	$query = 	"INSERT INTO ".$TblListe." (famille, libelle, ordre)
				 VALUES('".$famille."', '".$_POST["libelle"]."', ".$_POST["ordre"].")";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$id_liste = mysql_insert_id();
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
//var ListLength = window.opener.<?=$ListName;?>.length + 1;
//window.opener.<?=$ListName;?>.options[window.opener.<?=$ListName;?>.length] = new Option("<?=$_POST["libelle"];?>" , "<?=$id_liste;?>" , true , true)

opener.document.forms['frm'].submit();
self.close();
//window.opener.location.href = window.opener.location.href;
//self.close();
//-->
</SCRIPT>
<?
// validation du formulaire
}
?>

<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">

<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
		WriteBoxData2Begin("", "&nbsp;Ajout d'une donnée générique", "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Famille</td>
				<td class="TDFormData">
					<select name="famille">
						<option value="<?= $famille; ?>"><?= $famille; ?></option>
					</select>
				</td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Libellé</td>
				<td class="TDFormData"><input type="text" name="libelle" size="40" value="<?= $libelle ?>" maxlength="255"></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Ordre</td>
				<td class="TDFormData"><input type="text" name="ordre" size="2" style="text-align:right;" value="<?= $ordre ?>"></td>
			</tr>
		</table>
<?
WriteBTNFormPop($ShortFileName);
?>
		</form>
		</td>
	</tr>
</table>
<?
MSG("Attention ! La validation de ce formulaire réactualisera votre fenêtre principale. Si vos saisies n'ont pas été enregistrées, elles seront perdues.", "");
?>

<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
function CheckForm()
{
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
<? include "inc/bas_pop.php"; ?>

