<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_carte		= $_GET["id_carte"];
$t05_actif		= $_GET["t05_actif"];
$id_carte_fk	= $_POST["id_carte_fk"];

if ($id_carte == "")
{
	ERROR("Il faut sélectionner une carte");
}

if ($t05_actif == 1)
{
	ERROR("Impossible de supprimer si encore actif");
}

$NomCarte 	= GetUnicData($TblCarte, "id_carte = ".$id_carte, "nom_carte");
WriteTitrePage($NomCarte, "img_titre_carte.gif");

if ($_POST["submit"] != "" && $id_carte_fk != "")
{
	$query = "UPDATE ".$TblPosteCarte." SET id_carte_fk = ".$id_carte_fk." WHERE id_carte_fk = ".$id_carte;
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
}
if ($_POST["delete"] != "") 
{
	$query = "DELETE FROM ".$TblCarte." WHERE id_carte = ".$id_carte;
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

if (GetRecordCount($TblPosteCarte, " id_carte_fk = ".$id_carte) != "0")
{
		WriteBoxData2Begin("", "&nbsp;A remplacer par :", "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="TDFormData">
						<select name="id_carte_fk">
<?
$query = "SELECT id_carte, nom_carte FROM ".$TblCarte." WHERE t05_actif = '1' ORDER BY nom_carte";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_carte"] == $id_carte) { $Selected = " selected"; } else { $Selected = ""; }
?>
						<option value="<?= $data["id_carte"]; ?>"<?=$Selected;?>><?= $data["nom_carte"]; ?></option>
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
		WriteBoxData2Begin("", "&nbsp;Postes sur lesquels est installé la carte", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
<?
$query = "SELECT DISTINCT id_poste, nom_poste, raison_sociale
FROM t03_poste
LEFT JOIN t03_05_poste_carte ON id_poste_fk = id_poste
LEFT JOIN t01_client ON id_client = t03_poste.id_client_fk
WHERE id_carte_fk = ".$id_carte." ORDER BY raison_sociale, nom_poste";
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
		WriteBoxData2Begin("", "&nbsp;Suppression de la carte", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="Message"><br><img src="img/error.gif" align="absmiddle"><br><br>&nbsp;attention vous etes sur le point de supprimer définitivement la carte de la base de données</td>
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