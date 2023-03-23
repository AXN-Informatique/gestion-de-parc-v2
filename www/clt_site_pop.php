<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_client 	= $_GET["id_client"];
$id_site	= $_GET["id_site"];

if ($id_client == "")
{
	ERROR("Paramètre manquant.<br>id_client = ".$id_client);
}
$nom_client = GetUnicData($TblClient, "id_client = ".$id_client, "raison_sociale");
WriteTitrePage($nom_client, "");

// validation du formulaire
if ($_POST["submit"] != "")
{
	if ($id_site != "")
	{
		$query = 	"UPDATE ".$TblSite." SET
					id_client_fk = ".$id_client.",
					nom_site = '".$_POST["nom_site"]."',
					adresse = '".$_POST["adresse"]."',
					cp = '".$_POST["cp"]."',
					ville = '".$_POST["ville"]."',
					site_actif = '".$_POST["site_actif"]."'
					WHERE id_site = ".$id_site;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		// insertion du nouveau site dans les CM
		$result = mysql_query("SELECT * FROM t90_contrat_maintenance WHERE id_client_fk = ".$_GET["id_client"]);
		while ($data = mysql_fetch_array($result))	{
			if (getrecordcount($TblSiteCM,"id_cm_fk = ".$data["id_cm"]." AND id_site_fk = ".$id_site) == 0){
				$query = "INSERT INTO t90_17_site_cm (id_site_fk, id_cm_fk)
						 VALUES(".$id_site.",".$data["id_cm"].")";
				mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
			}
		}
		// insertion du nouveau site dans les CM
	}
	else
	{
		$query = 	"INSERT INTO ".$TblSite." (id_client_fk, nom_site, adresse, cp, ville, site_actif)
					 VALUES(".$id_client.",'".$_POST["nom_site"]."', '".$_POST["adresse"]."', '".$_POST["cp"]."', '".$_POST["ville"]."', '".$_POST["site_actif"]."')";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		
		// insertion du nouveau site dans les CM
		$id_site_new = mysql_insert_id();
		$result = mysql_query("SELECT * FROM t90_contrat_maintenance WHERE id_client_fk = ".$_GET["id_client"]);
		while ($data = mysql_fetch_array($result))	{
			$query = 	"INSERT INTO t90_17_site_cm (id_site_fk, id_cm_fk)
						 VALUES(".$id_site_new.",".$data["id_cm"].")";
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
		// insertion du nouveau site dans les CM
	}
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
opener.document.forms['frm'].submit();
self.close();
//-->
</SCRIPT>
<?
// validation du formulaire
}
if ($id_site != "") {$title = "Modification d'un site";} else {$title = "Création d'un site";}
?>

<table width="95%" align="center" border="0" cellspacing="01" cellpadding="0">
	<tr class="TDDataListTitre">
		<td nowrap>Nom</td>
		<td nowrap>Adresse</td>
		<td nowrap>CP Ville</td>
		<td nowrap>Actif</td>
	</tr>
<?
if ($id_client != ""){
	$query = "SELECT * FROM ".$TblSite." WHERE id_client_fk = ".$id_client;
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
		if (is_null($data["site_actif"]) || $data["site_actif"] == 0) { $ImgActif = "&nbsp;"; }
		else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
		if ($id_site == $data["id_site"]){$Class = "TDDataListOver";}
?>
	<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='clt_site_pop.php?id_client=<?= $id_client;?>&id_site=<?= $data["id_site"]; ?>'">
		<td nowrap><?= $data["nom_site"]; ?></td>
		<td nowrap><?= $data["adresse"]; ?></td>
		<td nowrap><?= $data["cp"]." ".$data["ville"]; ?></td>
		<td align="center"><?= $ImgActif; ?></td>
	</tr>
<?
	}
}
?>
</table>

<?
if ($id_site != "")
{
	$query = "SELECT * FROM ".$TblSite." WHERE id_site = ".$id_site;
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
	$nom_site = $data["nom_site"];
	$adresse = $data["adresse"];
	$cp = $data["cp"];
	$ville = $data["ville"];
	$site_actif = $data["site_actif"];
	}
}
?>

<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
		WriteBoxData2Begin("", $title, "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Nom</td>
				<td class="TDFormData"><input type="text" name="nom_site" size="40" style="text-align:left;" value="<?= $nom_site ?>" maxlength="100"></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Adresse</td>
				<td class="TDFormData"><input type="text" name="adresse" size="40" style="text-align:left;" value="<?= $adresse ?>" maxlength="100"></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">CP Ville</td>
				<td class="TDFormData">
					<input type="text" name="cp" size="3" style="text-align:left;" value="<?= $cp ?>" maxlength="5">
					<input type="text" name="ville" size="32" style="text-align:left;" value="<?= $ville ?>" maxlength="100">
				</td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="site_actif" value="1"<? if($site_actif == "1") { ?> checked<? } ?>></td>
			</tr>
		</table>
<?
WriteBTNFormPop($ShortFileName);
?>
		</td>
	</tr>
</table>
<?
MSG("Attention ! La validation de ce formulaire validera aussi celui de votre fenêtre principale.", "");
?>

<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
function CheckForm()
{
	if (frm.nom_site.value == "")
	{
		alert("Merci de saisir le nom du site");
		return false;
	}
}
//-->
</SCRIPT>
<? include "inc/bas_pop.php"; ?>

