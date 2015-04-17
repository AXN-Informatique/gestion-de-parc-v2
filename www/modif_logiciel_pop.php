<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_logiciel	= $_GET["id_logiciel"];
$t08_actif 		= $_GET["t08_actif"];
$id_logiciel_fk	= $_POST["id_logiciel_fk"];

if ($id_logiciel == "")
{
	ERROR("Il faut sélectionner un logiciel");
}

if ($t08_actif == 1)
{
	ERROR("Impossible de supprimer si encore actif");
}

$NomLogiciel 	= GetUnicData($TblLogiciel, "id_logiciel = ".$id_logiciel, "nom_logiciel");
WriteTitrePage($NomLogiciel, "img_titre_logiciel.gif");

if ($_POST["submit"] != "" && $id_logiciel_fk != "")
{
	$query = "UPDATE ".$TblCLTLogiciel." SET id_logiciel_fk = ".$id_logiciel_fk." WHERE id_logiciel_fk = ".$id_logiciel;
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
}
if ($_POST["delete"] != "")
{
	$query = "DELETE FROM ".$TblLogiciel." WHERE id_logiciel = ".$id_logiciel;
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
opener.location.reload();
window.close();
</SCRIPT>
<?
}
?>
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?

if (GetRecordCount($TblCLTLogiciel, " id_logiciel_fk = ".$id_logiciel) != "0")
{
		WriteBoxData2Begin("", "&nbsp;A remplacer par :", "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="TDFormData">
						<select name="id_logiciel_fk">
<?
$query = "SELECT id_logiciel, nom_logiciel, libelle FROM ".$TblLogiciel."
		  LEFT JOIN ".$TblListe." ON id_liste = id_editeur_fk
		  WHERE t08_actif = '1'
		  ORDER BY libelle, nom_logiciel";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
?>
						<option value="<?= $data["id_logiciel"]; ?>"><?= $data["libelle"]." - ".$data["nom_logiciel"]; ?></option>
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
		WriteBoxData2Begin("", "&nbsp;Postes sur lesquels est installé le logiciel", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
<?
$query =
"SELECT DISTINCT id_poste, nom_poste, raison_sociale
FROM ".$TblPoste."
LEFT JOIN ".$TblPosteLogiciel."
ON id_poste_fk = id_poste
LEFT JOIN ".$TblCLTLogiciel."
ON id_client_logiciel_fk = id_client_logiciel
LEFT JOIN ".$TblClient."
ON id_client = ".$TblPoste.".id_client_fk
WHERE id_logiciel_fk = ".$id_logiciel."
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
		WriteBoxData2Begin("", "&nbsp;Suppression du logiciel", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="Message"><br><img src="img/error.gif" align="absmiddle"><br><br>&nbsp;attention vous etes sur le point de supprimer définitivement le logiciel de la base de données</td>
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