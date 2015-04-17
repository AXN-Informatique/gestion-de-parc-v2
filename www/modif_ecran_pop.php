<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_ecran		= $_GET["id_ecran"];
$t09_actif		= $_GET["t09_actif"];
$id_ecran_fk	= $_POST["id_ecran_fk"];

if ($id_ecran == "")
{
	ERROR("Il faut sélectionner un écran");
}

if ($t09_actif == 1)
{
	ERROR("Impossible de supprimer si encore actif");
}

$NomEcran 	= GetUnicData($TblEcran, "id_ecran = ".$id_ecran, "modele_ecran");
WriteTitrePage($NomEcran, "img_titre_ecran.gif");

if ($_POST["submit"] != "" && $id_ecran_fk != "")
{
	$query = "UPDATE ".$TblPosteEcran." SET id_ecran_fk = ".$id_ecran_fk." WHERE id_ecran_fk = ".$id_ecran;
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
}
if ($_POST["delete"] != "") 
{
	$query = "DELETE FROM ".$TblEcran." WHERE id_ecran = ".$id_ecran;
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
opener.location.reload();
window.close();
//-->
</SCRIPT>
<?
}
?>
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?

if (GetRecordCount($TblPosteEcran, " id_ecran_fk = ".$id_ecran) != "0")
{
		WriteBoxData2Begin("", "&nbsp;A remplacer par :", "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="TDFormData">
						<select name="id_ecran_fk">
<?
$query = "SELECT id_ecran, libelle, modele_ecran FROM ".$TblEcran." LEFT JOIN ".$TblListe." ON id_liste = id_marque_ecran_fk WHERE t09_actif = '1' ORDER BY libelle, modele_ecran";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_ecran"] == $id_ecran) { $Selected = " selected"; } else { $Selected = ""; }
?>
						<option value="<?= $data["id_ecran"]; ?>"><?= $data["libelle"]." - ".$data["modele_ecran"]; ?></option>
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
		WriteBoxData2Begin("", "&nbsp;Postes sur lesquels est installé cet écran", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
<?
$query =
"SELECT DISTINCT id_poste, nom_poste, raison_sociale
FROM t03_poste
LEFT JOIN t03_09_poste_ecran
ON id_poste_fk = id_poste
LEFT JOIN t01_client
ON id_client = t03_poste.id_client_fk
WHERE id_ecran_fk = ".$id_ecran."
ORDER BY raison_sociale, nom_poste";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
		if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
				<tr class="<?=$Class;?>">
					<td class="TDFormTitre">Poste <?= $data["nom_poste"]; ?> sur <?= $data["raison_sociale"]; ?></td>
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
		WriteBoxData2Begin("", "&nbsp;Suppression de la ecran", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="Message"><br><img src="img/error.gif" align="absmiddle"><br><br>&nbsp;attention vous etes sur le point de supprimer définitivement cet écran de la base de données</td>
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