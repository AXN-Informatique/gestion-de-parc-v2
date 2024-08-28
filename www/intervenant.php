<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";
WriteTitrePage("Intervenants", "img_titre_intervenant.gif");

$id_intervenant = $_GET["id_intervenant"];

// validation du formulaire
if ($_POST["nom"] != "")
{
	if ($_POST["actif_axn"] == "") { $actif_axn = "0"; } else { $actif_axn = "1"; }
	// mise à jour
	if ( $id_intervenant != "")
	{
		$query = 	"UPDATE ".$TblIntervenant." SET nom = '".$_POST["nom"]."', prenom = '".$_POST["prenom"]."', ".
					" mail = '".$_POST["mail"]."',login = '".$_POST["user"]."',password = '".encrypt($_POST["password"])."', actif_axn = '".$actif_axn."'".
					" WHERE id_intervenant = ".$id_intervenant;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour

	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblIntervenant." (nom, prenom, mail, actif_axn, login, password)
					 VALUES('".$_POST["nom"]."', '".$_POST["prenom"]."', '".$_POST["mail"]."', ".$actif_axn.", '".$_POST["user"]."', '".encrypt($_POST["password"])."')";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_intervenant = mysql_insert_id();

		$RedirectFile = $FileName."id_intervenant=".$id_intervenant;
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

if ( $id_intervenant != "")
{
	$query = "SELECT * FROM ".$TblIntervenant." WHERE id_intervenant = ".$id_intervenant;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_intervenant = $data["id_intervenant"];
		$nom			= $data["nom"];
		$prenom 		= $data["prenom"];
		$mail 			= $data["mail"];
		$actif_axn 		= $data["actif_axn"];
		$login	 		= $data["login"];
		$password 		= $data["password"] ? decrypt($data["password"]) : '';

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
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un intervenant DGT", "", "ico_new.gif", "Nouvel intervenant DGT", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
			<input type="password" hidden></input> <!-- ajout pour palier à l'autocomplete sur le champ password dans ce formulaire -->
		<table width="50%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Nom</td>
				<td class="TDFormData"><input type="text" name="nom" value="<?=$nom;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Prénom</td>
				<td class="TDFormData"><input type="text" name="prenom" value="<?=$prenom;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Mail</td>
				<td class="TDFormData"><input type="text" name="mail" size="53" value="<?=$mail;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Login</td>
				<td class="TDFormData"><input type="text" name="user" size="53" value="<?=$login;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Mot de passe <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
				<td class="TDFormData">
                    <input type="password" id="password" name="password" size="53" data-hide value="<?=$password;?>">
                </td>
			</tr><tr>
				<td class="TDFormTitre">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="actif_axn" value="1"<? if($actif_axn == "1") { ?> checked<? } ?>></td>
			</tr>
		</table>
        <? if ($id_intervenant) { include 'partials/forms/afficher_cacher_button.php'; } ?>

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
					<td nowrap>Nom</td>
					<td nowrap>Prénom</td>
					<td nowrap>Mail</td>
					<td nowrap>Login</td>
					<td nowrap align="center" nowrap>Actif</td>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
$query = "SELECT * FROM ".$TblIntervenant." ORDER BY IF(actif_axn='1', 1, 2), nom, prenom";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if (is_null($data["actif_axn"]) || $data["actif_axn"] == 0) { $ImgActif = "&nbsp;"; }
	else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif DGT\">"; }
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
    if (is_null($data["actif_axn"]) || $data["actif_axn"] == 0) { $ImgActif = "&nbsp;"; $Class = "TDDataListInactif"; }

	if ($_GET['id_intervenant'] == $data["id_intervenant"]){$Class = "TDDataListOver";}
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_intervenant=<?= $data["id_intervenant"]; ?>'">
					<td nowrap><?= $data["nom"]; ?></td>
					<td nowrap><?= $data["prenom"]; ?></td>
					<td nowrap><?= $data["mail"]; ?></td>
					<td nowrap><?= $data["login"]; ?></td>
					<td nowrap align="center"><?= $ImgActif; ?></td>
					<!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_intervenant=<?= $data["id_intervenant"]; ?>'"></td> -->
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
	if (frm.nom.value == "")
	{
		alert("Merci de saisir le nom de l'intervenant");
		return false;
	}
}
//-->
</SCRIPT>
<script src="js/toggleVisibility.js"></script>
<? include "inc/bas.php"; ?>

