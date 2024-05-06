<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Services internes", "img_titre_service.gif");

$id_service = $_GET["id_service"];

// validation du formulaire
if ($_POST["nom_service"] != "")
{
	// mise à jour
	if ( $id_service != "")
	{
		$query = 	"UPDATE ".$TblService." SET nom_service = '".$_POST["nom_service"]."', t12_actif = '".$_POST["t12_actif"]."'". 
					" WHERE id_service = ".$id_service;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblService." (nom_service, id_client_fk)
					 VALUES('".$_POST["nom_service"]."', ".$Log_id_client.")";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_service = mysql_insert_id();
		
		$RedirectFile = $FileName."id_service=".$id_service;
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

if ( $id_service != "")
{
	$query = "SELECT * FROM ".$TblService." WHERE id_service = ".$id_service;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_service 	= $data["id_service"];
		$nom_service 	= $data["nom_service"];
		$t12_actif          = $data["t12_actif"];
		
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
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un service interne", "", "ico_new.gif", "Nouveau service", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Nom du service</td>
				<td class="TDFormData"><input type="text" name="nom_service" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$nom_service;?>" size="53" maxlength="50"></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="t12_actif" value="1"<? if($t12_actif == "1") { ?> checked<? } ?> <?=$Disabled;?> ></td>
			</tr>
		</table>
<?
			if ($ReadOnly == "") { WriteBTNForm(true, $ShortFileName); }
?>
		</form>
<?
		WriteBoxData2End();
?>
			<br>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Nom service</td>
					<td nowrap align="center">Actif</td>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
$query = "SELECT * FROM ".$TblService.$SQL_WhereClient." ORDER BY nom_service";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_service'] == $data["id_service"]){$Class = "TDDataListOver";}
	if (is_null($data["t12_actif"]) || $data["t12_actif"] == 0) { $ImgActif = "&nbsp;"; }
	else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_service=<?= $data["id_service"]; ?>'">
					<td nowrap><?= $data["nom_service"]; ?></td>
					<td nowrap align="center"><?= $ImgActif; ?></td>
					<!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_service=<?= $data["id_service"]; ?>'"></td> -->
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
	if (frm.nom_service.value == "")
	{
		alert("Merci de saisir le nom du service");
		return false;
	}
}
//-->
</SCRIPT>

<? include "inc/bas.php"; ?>

