<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_processeur		= $_GET["id_processeur"];
$t04_actif			= $_GET["t04_actif"];
$id_processeur_fk	= $_POST["id_processeur_fk"];

if ($id_processeur == "")
{
	ERROR("Il faut sélectionner un processeur");
}

if ($t04_actif == 1)
{
	ERROR("Impossible de supprimer si encore actif");
}

$NomProcesseur 	= GetUnicData($TblProcesseur, "id_processeur = ".$id_processeur, "nom_processeur");
WriteTitrePage($NomProcesseur, "img_titre_processeur.gif");

if ($_POST["submit"] != "" && $id_processeur_fk != "")
{
	$query = "UPDATE ".$TblPoste." SET id_processeur_fk = ".$id_processeur_fk." WHERE id_processeur_fk = ".$id_processeur;
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
}
if ($_POST["delete"] != "") 
{
	$query = "DELETE FROM ".$TblProcesseur." WHERE id_processeur = ".$id_processeur;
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

if (GetRecordCount($TblPoste, " id_processeur_fk = ".$id_processeur) != "0")
{
		WriteBoxData2Begin("", "&nbsp;A remplacer par :", "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="TDFormData">
						<select name="id_processeur_fk">
<?
$query =
"SELECT id_processeur, nom_processeur
FROM ".$TblProcesseur."
WHERE t04_actif = '1'
ORDER BY nom_processeur";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_processeur"] == $id_processeur) { $Selected = " selected"; } else { $Selected = ""; }
?>
						<option value="<?= $data["id_processeur"]; ?>"><?= $data["nom_processeur"]; ?></option>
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
		WriteBoxData2Begin("", "&nbsp;Postes sur lesquels est installé le processeur", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
<?
$query =
"SELECT DISTINCT id_poste, nom_poste, raison_sociale
FROM ".$TblProcesseur."
LEFT JOIN  ".$TblPoste."
ON id_processeur_fk = id_processeur
LEFT JOIN ".$TblClient."
ON id_client = id_client_fk
WHERE id_processeur_fk = ".$id_processeur."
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
		WriteBoxData2Begin("", "&nbsp;Suppression du processeur", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="Message"><br><img src="img/error.gif" align="absmiddle"><br><br>&nbsp;attention vous etes sur le point de supprimer définitivement ce processeur de la base de données</td>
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