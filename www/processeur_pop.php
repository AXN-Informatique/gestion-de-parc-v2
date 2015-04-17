<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

WriteTitrePage("Processeurs", "img_titre_processeur.gif");

$id_processeur = $_GET["id_processeur"];

// validation du formulaire
if ($_POST["nom_processeur"] != "")
{
	$query = 	"INSERT INTO ".$TblProcesseur." (nom_processeur)
				 VALUES('".$_POST["nom_processeur"]."')";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$id_processeur = mysql_insert_id();
	
	//$RedirectFile = $FileName."id_processeur=".$id_processeur;
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
//window.opener.location.href = window.opener.location.href;

opener.document.forms['frm'].submit();
self.close();
//window.opener.frm.submit.click();
//self.close();
//-->
</SCRIPT>
<?
// validation du formulaire
}

?>

<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
		WriteBoxData2Begin("", "&nbsp;Ajout d'un processeur", "", "", "", "'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Nom du processeur</td>
				<td class="TDFormData"><input type="text" name="nom_processeur" size="53" value="<?=$nom_processeur;?>"></td>
			</tr>
		</table>
<?
			WriteBTNFormPop($ShortFileName);
?>
		</form>
<?
		WriteBoxData2End();
?>
		</td>
	</tr>
</table>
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

<? include "inc/bas_pop.php"; ?>

