<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

WriteTitrePage("Logiciels", "img_titre_logiciel.gif");

$id_logiciel = $_GET["id_logiciel"];

// validation du formulaire
if ($_POST["nom_logiciel"] != "")
{
	if ($_POST["id_editeur_fk"] == "") { $id_editeur_fk = "NULL"; } else { $id_editeur_fk = $_POST["id_editeur_fk"]; }
	$query = 	"INSERT INTO ".$TblLogiciel." (id_editeur_fk, nom_logiciel, description)
				 VALUES(".$id_editeur_fk.", '".$_POST["nom_logiciel"]."', '".$_POST["description"]."')";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$id_logiciel = mysql_insert_id();
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
window.opener.location.href = window.opener.location.href;
self.close();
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
		WriteBoxData2Begin("", "&nbsp;Ajout d'un logiciel", "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Nom du logiciel</td>
				<td class="TDFormData"><input type="text" name="nom_logiciel" size="53" value="<?=$nom_logiciel;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Éditeur</td>
				<td class="TDFormData">
					<select name="id_editeur_fk">
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'editeur_logiciel' AND t00_actif = '1' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_editeur_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("editeur_logiciel", "frm.id_editeur_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Description</td>
				<td class="TDFormData"><textarea cols="40" rows="10" name="description"><?=$description;?></textarea></td>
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
	if (frm.nom_logiciel.value == "")
	{
		alert("Merci de saisir le nom du logiciel");
		return false;
	}
}
//-->
</SCRIPT>

<? include "inc/bas_pop.php"; ?>

