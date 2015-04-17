<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_peripherique	= $_GET["id_peripherique"];
$t13_actif			= $_GET["t13_actif"];
$id_peripherique_fk	= $_POST["id_peripherique_fk"];

if ($id_peripherique == "")
{
	ERROR("Il faut sélectionner un périphérique");
}

if ($t13_actif == 1)
{
	//ERROR("Impossible de supprimer si encore actif");
}

$NomPeriph 	= GetUnicData($TblPeripherique, "id_peripherique = ".$id_peripherique, "caracteristiques_peripherique");
WriteTitrePage($NomPeriph, "img_titre_peripherique.gif");

if ($_POST["submit"] != "" && $id_peripherique_fk != "")
{
	$query = "UPDATE ".$TblPoste." SET id_peripherique_fk = ".$id_peripherique_fk." WHERE id_peripherique_fk = ".$id_peripherique;
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
}
if ($_POST["delete"] != "") 
{
	$query = "DELETE FROM ".$TblProcesseur." WHERE id_peripherique = ".$id_peripherique;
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

if (GetRecordCount($TblPostePeriph, " id_peripherique_fk = ".$id_peripherique) != "0")
{
		WriteBoxData2Begin("", "&nbsp;A remplacer par :", "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="TDFormData">
						<select name="id_peripherique_fk">
<?
$query =
"SELECT id_peripherique, libelle
FROM ".$TblPeripherique."
LEFT JOIN ".$TblListe."
ON id_liste = id_type_peripherique_fk
WHERE t13_actif = '1'
";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_peripherique"] == $id_peripherique) { $Selected = " selected"; } else { $Selected = ""; }
?>
						<option value="<?= $data["id_peripherique"]; ?>"><?= $data["libelle"]; ?></option>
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
		WriteBoxData2Begin("", "&nbsp;Postes sur lesquels est installé le périphérique", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
<?
$query =
"SELECT DISTINCT id_poste, nom_poste, raison_sociale
FROM ".$TblPoste."
LEFT JOIN  ".$TblPostePeriph."
ON id_poste_fk = id_poste
LEFT JOIN ".$TblClient."
ON id_client = id_client_fk
WHERE id_peripherique_fk = ".$id_peripherique."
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
		WriteBoxData2Begin("", "&nbsp;Suppression du périphérique", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="Message"><br><img src="img/error.gif" align="absmiddle"><br><br>&nbsp;attention vous etes sur le point de supprimer définitivement ce périphérique de la base de données</td>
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