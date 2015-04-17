<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_client_logiciel	= $_GET["id_client_logiciel"];
$t01_08_actif = $_GET["t01_08_actif"];
$id_client_logiciel_fk	= $_POST["id_client_logiciel_fk"];


if ($id_client_logiciel == "")
{
	ERROR("Il faut sélectionner un logiciel");
}

if ($t01_08_actif == 1)
{
	ERROR("Impossible de supprimer si encore actif");
}

$id_logiciel	= GetUnicData($TblCLTLogiciel, "id_client_logiciel = ".$id_client_logiciel, "id_logiciel_fk");
$NomLogiciel 	= GetUnicData($TblLogiciel, "id_logiciel = ".$id_logiciel, "nom_logiciel");
WriteTitrePage($NomLogiciel, "img_titre_logiciel.gif");

if ($_POST["delete_logiciel"] != "") 
{
	$query = "DELETE FROM ".$TblCLTLogiciel." WHERE id_client_logiciel = ".$id_client_logiciel;
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
window.close()
opener.location.reload()
</SCRIPT>
<?
}
if ($_POST["delete_poste"] != "") 
{
	$query = "DELETE FROM ".$TblPosteLogiciel." WHERE id_client_logiciel_fk = ".$id_client_logiciel;
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
}
?>
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
$NbPostes = GetRecordCount($TblPosteLogiciel,"id_client_logiciel_fk = ".$id_client_logiciel);
if ( $NbPostes != "0")
{
		if ($NbPostes > 1) { $s = "s"; $x = "x"; } else { $s = ""; $x = ""; }
		MSG("Ce logiciel est encore atribué au".$x." poste".$s." ci-dessous","");

		WriteBoxData2Begin("", "&nbsp;Poste".$s." sur le".$s."quel".$s." est installé le logiciel", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
<?
$query = "SELECT DISTINCT id_poste, nom_poste
FROM t03_poste
LEFT JOIN t03_08_poste_logiciel ON id_poste_fk = id_poste
LEFT JOIN t01_08_client_logiciel ON id_client_logiciel_fk = id_client_logiciel
WHERE id_client_logiciel_fk = ".$id_client_logiciel." ORDER BY nom_poste";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
		if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
				<tr class="<?=$Class;?>">
					<td class="TDFormTitre">Poste <?= $data["nom_poste"]; ?></td>
				</tr>
<?
}
?>
			</table>
<?
			WriteBoxData2End();
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
<?MSG("Supprimer le logiciel de ce".$s." poste".$s."?","?");?>
				</tr><tr>
					<td align="center"><br>
						<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
							<input type="submit" name="delete_poste" value="    Oui" class="BTNDeleteOff" onMouseOver="this.className='BTNDeleteOver';" onMouseOut="this.className='BTNDeleteOff';">
							<input type="reset" name="reset" value="Non" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';" onclick="self.close()">
						</form>
					</td>
				</tr>
			</table>
<?
}
else
{
		WriteBoxData2Begin("", "&nbsp;Suppression du logiciel", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="2">
				<tr>
					<td align="center" class="Message"><br><img src="img/error.gif" align="absmiddle"><br><br>&nbsp;Attention vous etes sur le point de supprimer le logiciel de la liste des logiciels client</td>
				</tr><tr>
					<td align="center"><br>
						<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
							<input type="submit" name="delete_logiciel" value="    Supprimer" class="BTNDeleteOff" onMouseOver="this.className='BTNDeleteOver';" onMouseOut="this.className='BTNDeleteOff';">
							<input type="reset" name="reset" value="Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';" onclick="self.close()">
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