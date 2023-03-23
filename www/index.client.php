<?
// ---------------------------------------------- PARTIE CLIENT ou ADMIN AXN client choisi ---------------------------------------------- //
		$query = "SELECT * FROM ".$TblClient." WHERE id_client = ".$Log_id_client;
		$result = mysql_query($query);
		if (mysql_num_rows($result) > 0)
		{
			$data = mysql_fetch_array($result);
			$raison_sociale = $data["raison_sociale"];
			$adresse 		= $data["adresse"];
			$cp 			= $data["cp"];
			$ville 			= $data["ville"];
			$tel			= $data["tel"];
			$fax			= $data["fax"];
			$mail			= $data["mail"];
			$site			= $data["site"];

			$MsgErr = "";
		}
		else
		{
			$MsgErr = "<div align=\"center\" class=\"BOErr\">Erreur</div>";
		}
?>
			<table width="100%" cellspacing="0" cellpadding="0">
				<tr>
					<td valign="top">
<?
			WriteBoxDataBegin("&nbsp;<img src=\"img/ico_fiche_client.gif\" align=\"absmiddle\">&nbsp;Identification client", "");
?>
						<table _width="100%" border="0" cellspacing="02" cellpadding="02">
							<tr>
								<td colspan="2"><?= spacer(300, 1) ?></td>
							</tr><tr>
								<td class="TDFormTitre" align="center"><?=$raison_sociale;?></td>
							</tr><tr>
								<td class="TDFormTitre" align="center"><?=$adresse."<br>".$cp." ".$ville;?></td>
							</tr><tr>
								<td class="TDFormTitre" align="center">Tél : <?=$tel;?> - Fax : <?=$fax;?></td>
							</tr><tr>
								<td class="TDFormTitre" align="center"><?=$mail;?> - <?=$site;?></td>
							</tr>
						</table>
<?
			WriteBoxDataEnd();
?>
					</td>
					<td valign="top">
<?
if ($_SESSION['role'] === $roles['Super-Administrateur']):
			WriteBoxDataBegin("&nbsp;<img src=\"img/ico_acces_rapide.gif\" align=\"absmiddle\">&nbsp;Accès rapide", "");
?>
						<table _width="100%" border="0" cellspacing="02" cellpadding="02">
							<tr>
								<td class="TDFormTitre"><img src="img/ico_tache_poste.gif" align="absmiddle">&nbsp;Poste</td>
								<td class="TDFormData">
									<select name="id_poste" onchange="self.location.href='clt_poste_frm.php?id_poste='+this.value">
										<option value="">Choisissez un poste&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</option>
<?
		$query = "SELECT * FROM ".$TblPoste.$SQL_WhereClient." ORDER BY nom_poste";
		$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		while ($data = mysql_fetch_array($result))
		{
			if ($data["id_poste"] == $quick_nom_poste) { $Selected = " selected"; } else { $Selected = ""; }
?>
										<option value="<?= $data["id_poste"]; ?>"<?=$Selected;?>><?= $data["nom_poste"]; ?></option>
<?
		}
?>
									</select>&nbsp;
								</td>
							</tr><tr>
								<td class="TDFormTitre"><img src="img/ico_tache_imprimante.gif" align="absmiddle">&nbsp;Imprimante</td>
								<td class="TDFormData">
									<select name="id_imprimante" onchange="self.location.href='clt_imprimante.php?id_imprimante='+this.value">
									<option value="">Choisissez une imprimante&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</option>
<?
		$query = "SELECT * FROM ".$TblCLTImprim.$SQL_WhereClient." ORDER BY nom_imprimante";
		$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		while ($data = mysql_fetch_array($result))
		{
			if ($data["id_imprimante"] == $id_imprimante_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
									<option value="<?= $data["id_imprimante"]; ?>"<?=$Selected;?>><?= $data["nom_imprimante"]; ?></option>
<?
		}
?>
									</select>&nbsp;
								</td>
							</tr><tr>
								<td class="TDFormTitre"><img src="img/ico_tache_element_reseau.gif" align="absmiddle">&nbsp;Élément réseau</td>
								<td class="TDFormData">
									<select name="id_elemente_reseau" onchange="self.location.href='clt_element_reseau.php?id_element_reseau='+this.value">
									<option value="">Choisissez un élément réseau&nbsp;&nbsp;&nbsp;</option>
<?
		$query = "SELECT * FROM ".$TblElementReseau.$SQL_WhereClient." ORDER BY libelle_element";
		$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		while ($data = mysql_fetch_array($result))
		{
			if ($data["id_element_reseau"] == $id_element_reseau_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
									<option value="<?= $data["id_element_reseau"]; ?>"<?=$Selected;?>><?= $data["libelle_element"]; ?></option>
<?
		}
?>
									</select>&nbsp;
								</td>
							</tr><tr>
								<td class="TDFormTitre"><img src="img/ico_tache.gif" align="absmiddle">&nbsp;Interventions</td>
								<td class="TDFormData">
									<select name="id_tache" onchange="self.location.href='clt_tache.php?id_tache='+this.value">
									<option value="">Choisissez une intervention&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</option>
<?
		$query = "SELECT * FROM ".$TblTache.$SQL_WhereClient." ORDER BY id_tache DESC";
		$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		while ($data = mysql_fetch_array($result))
		{
			(strlen($data["num_tache_client"]) == 1) ? $NumTacheClient = "0".$data["num_tache_client"] : $NumTacheClient = $data["num_tache_client"];
?>
									<!-- <option value="<?//= $data["id_tache"]; ?>"><?//= "N°".$NumTacheClient." - ".dateUStoFR($data["date_demande"])." - ".substr($data["description_tache"], 0, 10)."..."; ?></option> -->
									<option value="<?= $data["id_tache"]; ?>"><?= "Demande N°".$NumTacheClient." du ".dateUStoFR($data["date_demande"]); ?></option>
<?
		}
?>
									</select>&nbsp;
								</td>
							</tr>
						</table>
<?
			WriteBoxDataEnd();
            endif;
?>
					</td>
				</tr>
			</table>

			<br>
<?
$query = "SELECT * FROM ".$TblDemandeInter.$SQL_WhereClient." AND (id_etat_fk NOT IN (".id_etat_termine.",".id_etat_abandon.",".id_annule_interne.") OR id_etat_fk Is NULL) ORDER BY id_demande_tache DESC";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
			WriteBoxData2Begin("TR_TachesNULL", "&nbsp;Liste des demandes d'intervention en cours (".mysql_num_rows($result).")", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="01" id="TR_TachesNULL">
				<tr class="TDDataListTitre">
					<td nowrap>N°</td>
					<td nowrap>Demande</td>
					<td nowrap>Matériel</td>
					<td nowrap>Problème</td>
					<td nowrap>Titre</td>
					<td nowrap align="center">&Eacute;tat</td>
<?
if ($Log_ClientComplexe == 1)	// on est en mode Admin/User chez le client
{
?>
					<td nowrap>Validée</td>
<?
}
?>
				</tr>
<?
while ($data = mysql_fetch_array($result))
{
	$Materiel = "<img src=\"img/ico_tache_parc_general.gif\" align=\"absmiddle\" alt=\"Matériel : Parc général\">&nbsp;Parc général";
	if (!is_null($data["id_poste_fk"]))
	{
		$ImgMateriel = "<img src=\"img/ico_tache_poste.gif\" align=\"absmiddle\" alt=\"Matériel : Poste\">&nbsp;";
		$Materiel = $ImgMateriel.GetUnicData($TblPoste, "id_poste = ".$data["id_poste_fk"], "nom_poste");
	}
	if (!is_null($data["id_imprimante_fk"]))
	{
		$ImgMateriel = "<img src=\"img/ico_tache_imprimante.gif\" align=\"absmiddle\" alt=\"Matériel : Imprimante\">&nbsp;";
		$Materiel = $ImgMateriel.GetUnicData($TblCLTImprim, "id_imprimante = ".$data["id_imprimante_fk"], "nom_imprimante");
	}
	if (!is_null($data["id_element_reseau_fk"]))
	{
		$ImgMateriel = "<img src=\"img/ico_tache_element_reseau.gif\" align=\"absmiddle\" alt=\"Matériel : Élément réseau\">&nbsp;";
		$Materiel = $ImgMateriel.GetUnicData($TblElementReseau, "id_element_reseau = ".$data["id_element_reseau_fk"], "libelle_element");
	}
	$Etat = "";// Remise à vide la variable $Etat;
	if (!is_null($data["id_etat_fk"]))
	{
		$Etat  = GetUnicData($TblListe, "id_liste = ".$data["id_etat_fk"], "libelle");
	}
	if ($Log_ClientComplexe == 1)	// on est en mode Admin/User chez le client
	{
		if (is_null($data["validation_adm_client"]) || $data["validation_adm_client"] == 0) {
			$ImgColor = "&nbsp;";
		}
		elseif ($data["validation_adm_client"] == '1'){
			$ImgColor = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Demande validée\">";
		}
		else {
			$ImgColor = "<img src=\"img/ico_btn_annuler_on.gif\" alt=\"Demande refusée\">";
		}
	}

	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_demande_tache'] == $data["id_demande_tache"]){$Class = "TDDataListOver";}
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='clt_tache.php?id_demande_tache=<?= $data["id_demande_tache"]; ?>'">
					<td nowrap><?= $data["num_tache_client"]; ?></td>
					<td nowrap><?= dateUStoFR($data["date_demande"]); ?></td>
					<td nowrap><?= $Materiel; ?></td>
					<td nowrap><?= $data["probleme"]; ?></td>
					<td><?= $data["titre"]; ?></td>
					<td><?= $Etat; ?></td>
<?
	if ($Log_ClientComplexe == 1)	// on est en mode Admin/User chez le client
	{
?>
					<td nowrap align="center"><?= $ImgColor; ?></td>
<?
	}
?>
				</tr>
<?
}
?>
			</table>
<?
			WriteBoxData2End();
?>

<?
	// ---------------------------------------------- /PARTIE CLIENT ou ADMIN AXN client choisi ---------------------------------------------- //
