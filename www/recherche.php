<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

$OrderBy = $_POST["OrderBy"];

WriteTitrePage("Liste des postes", "img_titre_poste.gif");

$id_utilisateur		= $_POST["id_utilisateur"];
$id_service			= $_POST["id_service"];
$id_imprimante		= $_POST["id_imprimante"];
$id_client_logiciel	= $_POST["id_client_logiciel"];
$id_processeur		= $_POST["id_processeur"];
$id_os_fk			= $_POST["id_os_fk"];
$poste_actif		= $_POST["poste_actif"];

if($id_utilisateur		!= "") { $JOIN = " LEFT JOIN ".$TblPosteUser." ON id_utilisateur_fk = ".$id_utilisateur; $AND = " AND id_poste = ".$TblPosteUser.".id_poste_fk"; }
if($id_imprimante		!= "") { $JOIN = $JOIN." LEFT JOIN ".$TblPosteImprim." ON id_imprimante_fk = ".$id_imprimante; $AND = $AND." AND id_poste = ".$TblPosteImprim.".id_poste_fk"; }
if($id_client_logiciel	!= "") { $JOIN = $JOIN." LEFT JOIN ".$TblPosteLogiciel." ON id_client_logiciel_fk = ".$id_client_logiciel; $AND = $AND." AND id_poste = ".$TblPosteLogiciel.".id_poste_fk"; }

if($id_service		!= "") { $AND = $AND." AND id_service_fk = ".$id_service;}
if($id_processeur	!= "") { $AND = $AND." AND id_processeur_fk = ".$id_processeur;}
if($id_os_fk		!= "") { $AND = $AND." AND id_os_fk = ".$id_os_fk;}
if($poste_actif		!= "") { $AND = $AND." AND poste_actif = ".$poste_actif;}

// Bloc de recherche ---------------------------------------------------------------------------------------
?>
<form action="" method="post" name="frm" id="frm">
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
			WriteBoxData2Begin("bloc_Search", "Recherche de postes", "", "ico_search.gif", "", "");
?>
			<table id="bloc_Search" name="bloc_Search" width="100%" border="0" cellspacing="02" cellpadding="0" bgcolor="#FFF6E4">
				<tr>
					<td valign="top">
						<table width="100%" border="0" cellspacing="2" cellpadding="0" bgcolor="#FFF6E4">
							<tr>
								<td class="TDFormTitre">Utilisateur</td>
								<td class="TDFormData">
									<select name ="id_utilisateur">
									<option value="">&nbsp;</option>
<?
$query = "SELECT * FROM ".$TblUser." WHERE t02_actif = '1' ORDER BY nom, prenom";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_utilisateur"] == $id_utilisateur) { $Selected = " selected"; } else { $Selected = ""; }
?>
									<option value="<?= $data["id_utilisateur"]; ?>"<?=$Selected;?>><?= $data["nom"]." ".$data["prenom"];?></option>
<?
}
?>
									</select>
								</td>
							</tr><tr>
								<td class="TDFormTitre">Imprimante</td>
								<td class="TDFormData">
									<select name="id_imprimante">
									<option value="">&nbsp;</option>
<?
$query = "SELECT * FROM ".$TblCLTImprim." WHERE t10_actif ='1' ORDER BY nom_imprimante";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_imprimante_modele_fk"] != "" && !is_null($data["id_imprimante_modele_fk"])) { $Modele = GetUnicData($TblImprimModel, "id_imprimante_modele = ".$data["id_imprimante_modele_fk"], "modele_imprimante"); }
	if ($data["id_imprimante"] == $id_imprimante) { $Selected = " selected"; } else { $Selected = ""; }
?>
									<option value="<?= $data["id_imprimante"]; ?>"<?=$Selected;?>><?= $data["nom_imprimante"]." - ".$Modele; ?></option>
<?
}
?>
									</select>
								</td>
							</tr><tr>
								<td class="TDFormTitre">Processeur</td>
								<td class="TDFormData">
									<select name="id_processeur"">
									<option value="">&nbsp;</option>
<?
$query = "SELECT * FROM ".$TblProcesseur." ORDER BY nom_processeur";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_processeur"] == $id_processeur) { $Selected = " selected"; } else { $Selected = ""; }
?>
									<option value="<?= $data["id_processeur"]; ?>"<?=$Selected;?>><?= $data["nom_processeur"]; ?></option>
<?
}
?>
									</select>
								</td>
							</tr><tr>
								<td class="TDFormTitre" valign="top">Poste actif</td>
								<td class="TDFormData"><input type="checkbox" name="poste_actif" value="1"<? if($poste_actif == "1") { ?> checked<? } ?>></td>
							</tr>
						</table>
					</td>
					<td valign="top">
						<table width="100%" border="0" cellspacing="2" cellpadding="0">
							<tr>
								<td class="TDFormTitre">Service</td>
								<td class="TDFormData">
									<select name="id_service">
									<option value="">&nbsp;</option>
<?
$query = "SELECT * FROM ".$TblService." WHERE t12_actif ORDER BY nom_service";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_service"] == $id_service) { $Selected = " selected"; } else { $Selected = ""; }
?>
									<option value="<?= $data["id_service"]; ?>"<?=$Selected;?>><?= $data["nom_service"]; ?></option>
<?
}
?>
									</select>
								</td>
							</tr><tr>
								<td class="TDFormTitre">Logiciel</td>
								<td class="TDFormData">
									<select name="id_client_logiciel">
									<option value="">&nbsp;</option>
<?
$query = "SELECT * FROM ".$TblCLTLogiciel. " LEFT JOIN ".$TblLogiciel." ON id_logiciel = id_logiciel_fk ORDER BY nom_logiciel";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if (!is_null($data["id_type_licence_fk"])) { $Licence  = "(".GetUnicData($TblListe, "id_liste = ".$data["id_type_licence_fk"], "libelle").")"; } else { $Licence = ""; }
	if ($data["id_client_logiciel"] == $id_client_logiciel) { $Selected = " selected"; } else { $Selected = ""; }
?>
									<option value="<?= $data["id_client_logiciel"]; ?>"<?=$Selected;?>><?= $data["nom_logiciel"]. " ".$Licence; ?></option>
<?
}
?>
									</select>
								</td>
							</tr><tr>
								<td class="TDFormTitre">Système</td>
								<td class="TDFormData">
									<select name="id_os_fk">
									<option value="">&nbsp;</option>
<?
$query = "SELECT DISTINCT libelle, id_os_fk FROM ".$TblListe." INNER JOIN ".$TblPoste." ON id_liste = id_os_fk WHERE famille = 'os' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_os_fk"] == $id_os_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
									<option value="<?= $data["id_os_fk"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
									</select>
								</td>
							</tr>
						</table>
					</td>
				</tr><tr>
					<td colspan="2" align="center">
						<input type="submit" name="valider" value=" Rechercher" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
						<input type="reset" name="reset" value="     Réinitialiser" class="BTNModifOff" onMouseOver="this.className='BTNModifOver';" onMouseOut="this.className='BTNModifOff';" onclick="self.location.href='<?=$ShortFileName;;?>'">
					</td>
				</tr>
			</table>
<?
			WriteBoxData2End();
?>
		</td>
	</tr>
</table>
<br>
<?
// /Bloc de recherche ---------------------------------------------------------------------------------------
?>

<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
<?
if ($OrderBy == "") {$OrderBy = "raison_sociale"; }
$query =
"SELECT DISTINCT id_poste, nom_poste, poste_actif, modele_poste, raison_sociale, TblMarque.libelle AS marque, TblType.libelle AS type, nom_service
FROM ".$TblPoste."
LEFT JOIN ".$TblPosteModel."
ON id_poste_modele = id_poste_modele_fk
LEFT JOIN ".$TblListe." TblMarque
ON TblMarque.id_liste = id_marque_fk
LEFT JOIN ".$TblListe." TblType
ON TblType.id_liste = id_type_poste_fk
LEFT JOIN ".$TblService."
ON id_service = id_service_fk
LEFT JOIN ".$TblClient."
ON id_client = ".$TblPoste.".id_client_fk
".$JOIN."
WHERE 1
".$AND."
ORDER BY poste_actif DESC, ".$OrderBy;

$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
$NbrEnregistrement = mysql_num_rows($result);
if ($NbrEnregistrement > 1) {$s = "s";} else {$s = "";}

?>
				<tr class="TDDataListTitre">
					<td colspan="7" nowrap align="left">&nbsp;<?= $NbrEnregistrement;?> enregistrement<?= $s;?></td>
				</tr>
<?
if($NbrEnregistrement == 0)
{
?>
				<tr class="TDDataList1">
					<td colspan="7" nowrap align="center">Aucun poste ne correspond à la recherche</td>
				</tr>
<?
}
else
{
?>
				<tr class="TDDataListTitre">
					<td nowrap>
						<INPUT type="hidden" id="OrderBy" name="OrderBy" value="">
						<? SetOrderBy($ShortFileName."?", "raison_sociale", "Client")?>
					</td>
					<td nowrap><? SetOrderBy($ShortFileName."?", "nom_poste", "Nom du poste")?></td>
					<td nowrap><? SetOrderBy($ShortFileName."?", "marque", "Modèle")?></td>
					<td nowrap><? SetOrderBy($ShortFileName."?", "type", "Type")?></td>
					<td nowrap><? SetOrderBy($ShortFileName."?", "nom_service", "Service")?></td>
					<td nowrap align="center"></td>
					<td nowrap align="center">Actif</td>
				</tr>
<?
while ($data = mysql_fetch_array($result))
{
	$Modele = $data["marque"]." ".$data["modele_poste"];
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if (is_null($data["poste_actif"]) || $data["poste_actif"] == 0) { $ImgActif = "&nbsp;"; $Class = "TDDataListInactif"; }
	else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer" onclick="self.location.href='clt_poste_frm.php?id_poste=<?= $data["id_poste"]; ?>'">
					<td><?= $data["raison_sociale"]; ?></td>
					<td nowrap><?= $data["nom_poste"]; ?></td>
					<td nowrap><?= $Modele; ?></td>
					<td nowrap><?= $data["type"]; ?></td>
					<td nowrap><?= $data["nom_service"]; ?></td>
					<td nowrap align="center"></td>
					<td nowrap align="center"><?= $ImgActif; ?></td>
				</tr>
<?
}
}
?>
			</table>

		</td>
	</tr>
</table>
</form>
<br>
<? include "inc/bas.php"; ?>

