<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

WriteTitrePage("Modèles d'imprimantes", "img_titre_modele_imprimante.gif");

// validation du formulaire
if ($_POST["id_marque_imprimante_fk"] != "")
{
	if ($_POST["id_marque_imprimante_fk"] == "") { $id_marque_imprimante_fk = "NULL"; } else { $id_marque_imprimante_fk = $_POST["id_marque_imprimante_fk"]; }
	if ($_POST["id_technologie_imprimante_fk"] == "") { $id_technologie_imprimante_fk = "NULL"; } else { $id_technologie_imprimante_fk = $_POST["id_technologie_imprimante_fk"]; }
	if ($_POST["couleur"] == "") { $couleur = "0"; } else { $couleur = "1"; }
	$query = 	"INSERT INTO ".$TblImprimModel." (id_marque_imprimante_fk, id_technologie_imprimante_fk, modele_imprimante, couleur)
				 VALUES(".$id_marque_imprimante_fk.", ".$id_technologie_imprimante_fk.", '".$_POST["modele_imprimante"]."', '".$couleur."')";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$id_imprimante_modele = mysql_insert_id();
	
	//$RedirectFile = $FileName."id_imprimante_modele=".$id_imprimante_modele;
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
window.opener.location.href = window.opener.location.href;
self.close();
//self.location.href = "<?=$RedirectFile;?>";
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
		WriteBoxData2Begin("", "&nbsp;Ajout d'un modèle d'imprimante", "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="50%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Marque</td>
				<td class="TDFormData">
					<select name="id_marque_imprimante_fk">
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'marque' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_marque_imprimante_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("marque", "frm.id_marque_imprimante_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">Modèle</td>
				<td class="TDFormData"><input type="text" name="modele_imprimante" value="<?=$modele_imprimante;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Technologie</td>
				<td class="TDFormData">
					<select name="id_technologie_imprimante_fk">
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'technologie_imprimante' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_technologie_imprimante_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("technologie_imprimante", "frm.id_technologie_imprimante_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">Couleur</td>
				<td class="TDFormData"><input type="checkbox" name="couleur" value="1"<? if($couleur == "1") { ?> checked<? } ?>></td>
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
	if (frm.id_marque_imprimante_fk.value == "")
	{
		alert("Merci de choisir la marque de l'imprimante");
		return false;
	}
}
//-->
</SCRIPT>

<? include "inc/bas_pop.php"; ?>

