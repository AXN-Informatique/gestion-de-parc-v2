<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

WriteTitrePage("Modèles de postes", "img_titre_poste.gif");

// validation du formulaire
if ($_POST["id_marque_fk"] != "")
{
	if ($_POST["id_marque_fk"] 		== "") { $id_marque_fk 		= "NULL"; } else { $id_marque_fk 		= $_POST["id_marque_fk"]; 		}
	if ($_POST["id_type_poste_fk"] 	== "") { $id_type_poste_fk 	= "NULL"; } else { $id_type_poste_fk 	= $_POST["id_type_poste_fk"]; 	}
	$query = 	"INSERT INTO ".$TblPosteModel." (id_marque_fk, id_type_poste_fk, modele_poste)
				 VALUES(".$id_marque_fk.", ".$id_type_poste_fk.", '".$_POST["modele_poste"]."')";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$id_poste_modele = mysql_insert_id();
	
	//$RedirectFile = $FileName."id_poste_modele=".$id_poste_modele;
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
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un modèle de poste", "", "ico_new.gif", "Nouveau modèle de poste", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="50%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Marque</td>
				<td class="TDFormData">
					<select name="id_marque_fk">
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'marque' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_marque_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("marque", "frm.id_marque_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">Type de poste</td>
				<td class="TDFormData">
					<select name="id_type_poste_fk">
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'type_poste' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_type_poste_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("type_poste", "frm.id_type_poste_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">Modèle</td>
				<td class="TDFormData"><input type="text" name="modele_poste" size="10" value="<?=$modele_poste;?>"></td>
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
<br>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
function CheckForm()
{
	if (frm.id_marque_fk.value == "")
	{
		alert("Merci de choisir la marque du poste");
		return false;
	}
}
//-->
</SCRIPT>

<? include "inc/bas_pop.php"; ?>

