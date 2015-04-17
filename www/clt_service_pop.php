<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

WriteTitrePage("Services internes", "img_titre_service.gif");

// validation du formulaire
if ($_POST["nom_service"] != "")
{
	$query = 	"INSERT INTO ".$TblService." (nom_service, id_client_fk)
				 VALUES('".$_POST["nom_service"]."', ".$Log_id_client.")";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$id_service = mysql_insert_id();
	
	//$RedirectFile = $FileName."id_service=".$id_service;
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
		WriteBoxData2Begin("", "&nbsp;Ajout d'un service interne", "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Nom du service</td>
				<td class="TDFormData"><input type="text" name="nom_service" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$nom_service;?>" size="53" maxlength="50"></td>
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
	if (frm.nom_service.value == "")
	{
		alert("Merci de saisir le nom du service");
		return false;
	}
}
//-->
</SCRIPT>

<? include "inc/bas_pop.php"; ?>

