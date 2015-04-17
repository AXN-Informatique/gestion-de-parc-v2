<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_poste_modele		= $_GET["id_poste_modele"];
$t14_actif				= $_GET["t14_actif"];
$id_poste_modele_fk		= $_POST["id_poste_modele_fk"];

if ($id_poste_modele == "")
{
	ERROR("Il faut sélectionner un modèle de poste");
}

if ($t14_actif == 1)
{
	ERROR("Impossible de supprimer si encore actif");
}

$ModelePoste = GetUnicData($TblPosteModel, "id_poste_modele = ".$id_poste_modele, "modele_poste");
WriteTitrePage($ModelePoste, "img_titre_poste.gif");

if ($_POST["submit"] != "" && $id_poste_modele_fk != "")
{
	$query = "UPDATE ".$TblPoste." SET id_poste_modele_fk = ".$id_poste_modele_fk." WHERE id_poste_modele_fk = ".$id_poste_modele;
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
}
if ($_POST["delete"] != "") 
{
	$query = "DELETE FROM ".$TblPosteModel." WHERE id_poste_modele = ".$id_poste_modele;
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
window.close()
opener.location.reload()
</SCRIPT>
<?
}
?>
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
if (GetRecordCount($TblPoste, " id_poste_modele_fk = ".$id_poste_modele) != "0")
{
		WriteBoxData2Begin("", "&nbsp;A remplacer par :", "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="TDFormData">
						<select name="id_poste_modele_fk">
<?
$query =
"SELECT id_poste_modele, id_type_poste_fk, modele_poste, TblMarque.libelle AS marque, TblType.libelle AS type, t14_actif
FROM ".$TblPosteModel."
LEFT JOIN ".$TblListe." TblMarque
ON TblMarque.id_liste = id_marque_fk
LEFT JOIN ".$TblListe." TblType
ON TblType.id_liste = id_type_poste_fk
WHERE t14_actif = '1'
ORDER BY TblMarque.libelle, modele_poste";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_poste_modele"] == $id_poste_modele) { $Selected = " selected"; } else { $Selected = ""; }
?>
						<option value="<?= $data["id_poste_modele"]; ?>"<?=$Selected;?>><?=$data["marque"]." - ".$data["modele_poste"]." - (".$data["type"].")"; ?></option>
<?
}
?>
						</select>
					</td>
				</tr>
			</table>
<?
		WriteBTNFormPop($ShortFileName);
?>			
		</form>

<?
		WriteBoxData2End();
?>
		<br>
<?
		WriteBoxData2Begin("", "&nbsp;Postes utilisant ce type de modèle de poste", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
<?
$query =
"SELECT DISTINCT id_poste, nom_poste, raison_sociale
FROM ".$TblPosteModel."
LEFT JOIN ".$TblPoste."
ON id_poste_modele_fk = id_poste_modele
LEFT JOIN ".$TblClient."
ON id_client = id_client_fk
WHERE id_poste_modele = ".$id_poste_modele."
ORDER BY raison_sociale, modele_poste";

$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
		if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
				<tr class="<?=$Class;?>">
					<td class="TDFormTitre"><?= $data["nom_poste"]; ?> sur <?= $data["raison_sociale"]; ?></td>
				</tr>
<?
}
?>


			</table>
<?
			WriteBoxData2End();
}
else
{
		WriteBoxData2Begin("", "&nbsp;Suppression d'un modèle de poste", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="Message"><br><img src="img/error.gif" align="absmiddle"><br><br>&nbsp;attention vous etes sur le point de supprimer définitivement ce modèle de poste de la base de données</td>
				</tr><tr>
					<td align="center"><br>
						<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
							<input type="submit" name="delete" value="    Supprimer" class="BTNDeleteOff" onMouseOver="this.className='BTNDeleteOver';" onMouseOut="this.className='BTNDeleteOff';">
							<input type="reset" name="reset" value="  Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';" onclick="self.close()">
						</form>
					</td>
				</tr>
			</table>
<?
			WriteBoxData2End();
}
?>
		</td>
	</tr>
</table>
<?
include "inc/bas_pop.php";
?>