<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_imprimante_modele		= $_GET["id_imprimante_modele"];
$t11_actif					= $_GET["t11_actif"];
$id_imprimante_modele_fk	= $_POST["id_imprimante_modele_fk"];

if ($id_imprimante_modele == "")
{
	ERROR("Il faut sélectionner une imprimante");
}

if ($t11_actif == 1)
{
	ERROR("Impossible de supprimer si encore actif");
}

$NomImprimante 	= GetUnicData($TblImprimModel, "id_imprimante_modele = ".$id_imprimante_modele, "modele_imprimante");
WriteTitrePage($NomImprimante, "img_titre_modele_imprimante.gif");

if ($_POST["submit"] != "" && $id_imprimante_modele_fk != "")
{
	$query = "UPDATE ".$TblCLTImprim." SET id_imprimante_modele_fk = ".$id_imprimante_modele_fk." WHERE id_imprimante_modele_fk = ".$id_imprimante_modele;
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
}
if ($_POST["delete"] != "") 
{
	$query = "DELETE FROM ".$TblImprimModel." WHERE id_imprimante_modele = ".$id_imprimante_modele;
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
if (GetRecordCount($TblCLTImprim, " id_imprimante_modele_fk = ".$id_imprimante_modele) != "0")
{
		WriteBoxData2Begin("", "&nbsp;A remplacer par :", "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="TDFormData">
						<select name="id_imprimante_modele_fk">
<?
$query = "SELECT id_imprimante_modele, modele_imprimante, libelle FROM ".$TblImprimModel." LEFT JOIN ".$TblListe." ON id_liste = id_marque_imprimante_fk WHERE t11_actif = '1' ORDER BY libelle, modele_imprimante";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_imprimante_modele"] == $id_imprimante_modele) { $Selected = " selected"; } else { $Selected = ""; }
?>
						<option value="<?= $data["id_imprimante_modele"]; ?>"<?=$Selected;?>><?= $data["libelle"]." - ".$data["modele_imprimante"]; ?></option>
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
		WriteBoxData2Begin("", "&nbsp;Client chez qui ce modèle d'imprimante est installé", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
<?
$query =
"SELECT DISTINCT id_imprimante, nom_imprimante, raison_sociale
FROM ".$TblCLTImprim."
LEFT JOIN ".$TblImprimModel."
ON id_imprimante_modele =  id_imprimante_modele_fk
LEFT JOIN ".$TblClient."
ON id_client = id_client_fk
WHERE id_imprimante_modele = ".$id_imprimante_modele."
ORDER BY raison_sociale, nom_imprimante";

$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
		if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
				<tr class="<?=$Class;?>">
					<td class="TDFormTitre">Imprimante <?= $data["nom_imprimante"]; ?> sur <?= $data["raison_sociale"]; ?></td>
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
		WriteBoxData2Begin("", "&nbsp;Suppression d'une imprimante", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="Message"><br><img src="img/error.gif" align="absmiddle"><br><br>&nbsp;attention vous etes sur le point de supprimer définitivement cette imprimante de la base de données</td>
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