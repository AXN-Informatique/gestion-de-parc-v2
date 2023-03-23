<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Objets de compte-rendu", "img_titre_service.gif");

$id_objet_compte_rendu = $_GET["id_objet_compte_rendu"];

// validation du formulaire
if ($_POST["designation"] != "")
{
	// mise à jour
	if ( $id_objet_compte_rendu != "")
	{
		$query = 	"UPDATE ".$TblObjetsCompteRendu." SET designation = '".$_POST["designation"]."', t19_actif = '".($_POST["t19_actif"] == '' ? 0 : 1)."'".
					" WHERE id_objet_compte_rendu = ".$id_objet_compte_rendu;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblObjetsCompteRendu." (designation, id_client_fk)
					 VALUES('".$_POST["designation"]."', ".$Log_id_client.")";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        $id_objet_compte_rendu = mysql_insert_id();
		
		$RedirectFile = $FileName."id_objet_compte_rendu=".$id_objet_compte_rendu;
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

if ( $id_objet_compte_rendu != "")
{
	$query = "SELECT * FROM ".$TblObjetsCompteRendu." WHERE id_objet_compte_rendu = ".$id_objet_compte_rendu;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_objet_compte_rendu 	= $data["id_objet_compte_rendu"];
		$designation 	= $data["designation"];
		$t19_actif          = $data["t19_actif"];
		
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
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un objet de compte-rendu", "", "ico_new.gif", "Nouveau objet", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Désignation</td>
				<td class="TDFormData"><input type="text" name="designation" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$designation;?>" size="53" maxlength="50"></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="t19_actif" value="1"<? if($t19_actif == "1") { ?> checked<? } ?> <?=$Disabled;?> ></td>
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
					<td nowrap>Désignation</td>
					<td nowrap align="center">Actif</td>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
$query = "SELECT * FROM ".$TblObjetsCompteRendu.$SQL_WhereClient." ORDER BY designation";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_objet_compte_rendu'] == $data["id_objet_compte_rendu"]){$Class = "TDDataListOver";}
	if (is_null($data["t19_actif"]) || $data["t19_actif"] == 0) { $ImgActif = "&nbsp;"; }
	else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_objet_compte_rendu=<?= $data["id_objet_compte_rendu"]; ?>'">
					<td nowrap><?= $data["designation"]; ?></td>
					<td nowrap align="center"><?= $ImgActif; ?></td>
					<!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_objet_compte_rendu=<?= $data["id_objet_compte_rendu"]; ?>'"></td> -->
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
	if (frm.designation.value == "")
	{
		alert("Merci de saisir la désignation");
		return false;
	}
}
//-->
</SCRIPT>

<? include "inc/bas.php"; ?>

