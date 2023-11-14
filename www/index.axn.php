<?
// ---------------------------------------------- PARTIE ADMINISTRATEUR AXN ---------------------------------------------- //
?>
			<br>
<?
			$NB_Taches = GetRecordCount($TblDemandeInter, " (id_etat_fk NOT IN (".id_etat_termine.",".id_etat_abandon.",".id_annule_interne.") OR id_etat_fk IS NULL)");
			WriteBoxData2Begin("TR_TachesNULL", "&nbsp;Liste des demandes d'intervention en cours pour tous les clients (".$NB_Taches.")", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="01" id="TR_TachesNULL">
				<tr class="TDDataListTitre">
					<td nowrap>Client</td>
					<td nowrap>N°</td>
					<td nowrap>Demande</td>
					<td nowrap>Matériel</td>
					<td nowrap>Titre</td>
					<td nowrap align="center">&Eacute;tat</td>
					<td nowrap>Validée</td>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
		//$query = "SELECT * FROM ".$TblTache." WHERE date_realisation IS NULL ORDER BY id_tache DESC";
		$query = "SELECT * FROM ".$TblDemandeInter." WHERE (id_etat_fk NOT IN (".id_etat_termine.",".id_etat_abandon.",".id_annule_interne.") OR id_etat_fk Is NULL) ORDER BY date_demande DESC"; // modif ASC en DESC PMN 2011-02-01
		$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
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
			$NomClient = GetUnicData($TblClient, "id_client = ".$data["id_client_fk"], "raison_sociale");
			
			if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
			
			if (is_null($data["validation_adm_client"]) || $data["validation_adm_client"] == 0) { $ImgColor = "&nbsp;"; }
			else { $ImgColor = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Demande validée\">"; }
			
			$Etat = "";// Remise à vide la variable $Etat;
			if (!is_null($data["id_etat_fk"]))
			{
				$Etat  = GetUnicData($TblListe, "id_liste = ".$data["id_etat_fk"], "libelle");
			}
?>
				<tr class="<?=$Class;?>"
                    onMouseOver="this.className='TDDataListOver'"
                    onMouseOut="this.className='<?=$Class;?>'"
                    title="Voir la demande d'intervention"
                    style="cursor: pointer;"
                    onclick="self.location.href='index.php?connect_client=<?= $data["id_client_fk"]; ?>&id_tache=<?= $data["id_tache"]; ?>'"
                >
					<td nowrap><?= $NomClient; ?></td>
					<td nowrap><?= $data["num_tache_client"]; ?></td>
					<td nowrap><?= dateUStoFR($data["date_demande"]); ?></td>
					<td nowrap><?= $Materiel; ?></td>
					<td><?= $data["titre"]; ?></td>
					<td><?= $Etat; ?></td>
					<td nowrap align="center"><?= $ImgColor; ?></td>
					<!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='clt_tache.php?id_tache=<?= $data["id_tache"]; ?>'"></td> -->
				</tr>
<?
		}
?>
			</table>
<?
			WriteBoxData2End();
?>

<?
	// ---------------------------------------------- /PARTIE ADMINISTRATEUR AXN ---------------------------------------------- //