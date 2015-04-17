<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

getPrintHeader();	// Entête de la page d'impresison

$id_intervention 	= $_GET["id_intervention"];
$id_demande_tache	= $_GET["id_demande_tache"];

if($id_demande_tache){
	$query = "SELECT * FROM ".$TblDemandeInter." WHERE id_demande_tache = ".$id_demande_tache;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0){
		$data = mysql_fetch_array($result);
		$id_demande_tache 			= $data["id_demande_tache"];
		$id_intervention 			= $data["id_intervention"];
		$id_client_fk				= $data["id_client_fk"];
		$num_tache_client			= $data["num_tache_client"];
		$num_intervention_demande	= $data["num_intervention_demande"];
		$id_poste_fk 				= $data["id_poste_fk"];
		$id_imprimante_fk 			= $data["id_imprimante_fk"];
		$id_element_reseau_fk 		= $data["id_element_reseau_fk"];
		$date_demande 				= dateUStoFR($data["date_demande"]);
		$demandeur 					= $data["demandeur"];
		$id_service_fk 				= $data["id_service_fk"];
		$probleme    				= $data["probleme"];
		$description_tache			= $data["description_tache"];
		$sujet     					= $data["sujet"];
		$id_client_logiciel_fk 		= $data["id_client_logiciel_fk"];
		$sujet_install				= $data["sujet_install"];
		$sujet_maintenance			= $data["sujet_maintenance"];
		$sujet_formation			= $data["sujet_formation"];
		$compte_rendu     			= $data["compte_rendu"];
		$date_realisation 			= dateUStoFR($data["date_realisation"]);
		$id_etat_fk 				= $data["id_etat_fk"];
		$temps 						= substr($data["temps_intervention"], 0, 5);
		
		$temps						= str_replace(":", " h ", $temps);
		
		$validation_adm_client		= $data["validation_adm_client"];
		$num_affaire				= $data["num_affaire"];
		$pieces_vente				= $data["pieces_vente"];
		$lieu_intervention			= $data["lieu_intervention"];
		$site_geographique			= $data["site_geographique"];
		$titre						= $data["titre"];
		$demandeur_axn				= $data["demandeur_axn"];
		
		$MsgErr = "";
		
		$SousTitreRubDemande		= " Demande d'intervention N°".$num_tache_client." - ".strtoupper(GetUnicData($TblClient, "id_client = ".$id_client_fk, "raison_sociale"));
		$SousTitreRubIntervention	= " Compte-rendu d'intervention  N°".$num_tache_client." - ".$num_intervention_demande;
	}
}else{
	$SousTitreRubDemande 		= " Demande d'intervention N° <img src='img/_.gif' width='30' height='1'>- Client : ";
	$SousTitreRubIntervention	= " Compte-rendu d'intervention ";
	$description_tache 			= "&nbsp;";
	$compte_rendu				= "&nbsp;";
}

$FormSeparator = "<tr><td colspan=\"10\" style=\"border-top:solid 1px #E0AD37;\"><img src=\"img/_.gif\"></td></tr>";

function Checkbox($OnOff) {
	echo '<img src="img/ico_coche_'.$OnOff.'.gif" align="absmiddle">';
}
?>
<table _width="95%" align="center" border="0" cellspacing="0" cellpadding="0" class="NoPrint">
	<tr>
		<td align="right"><a href="javascript:self.print()">Imprimer la fiche&nbsp;<img src="img/ico_tache_imprimante.gif" align="absmiddle" alt="Imprimer la fiche d'intervention" border="0"></a></td>
	</tr>
</table>
<table class="table_main_prentation_print" align="center" border="0" cellspacing="0" cellpadding="0" _style="border:solid 1px Red;">
	<tr>
		<td class="TDFormData">
<?
		// Cadre de demande d'intervention
		WriteBoxData2Begin("", "&nbsp;".strtoupper($SousTitreRubDemande), "center", "", "", "");
?>
			<table width="100%" border="0" cellspacing="02" cellpadding="0" _style="border:solid 1px green;">
				<tr>
					<td class="TDFormTitre" _valign="top" align="center">Titre</td>
					<td class="TDFormData"><?=$titre;?>
				</tr>
				<?=$FormSeparator;?>
				<tr>
					<td class="TDFormTitre" _valign="top" align="left">Matériel concerné</td>
					<td class="TDFormData">
						<table border="0" cellspacing="02" cellpadding="0">
						<? if ((is_null($id_poste_fk) && is_null($id_imprimante_fk) && is_null($id_element_reseau_fk)) && $id_demande_tache != "") {?>
							<tr>
								<td class="TDFormData"><?Checkbox("on");?></td>
								<td class="TDFormData">Parc en général</td>
								<td class="TDFormData">&nbsp;</td>
								<td class="TDFormData">&nbsp;</td>
							</tr>
						<?}
						if (!is_null($id_poste_fk)) {?>
							<tr>
								<td class="TDFormData"><? Checkbox("on");?></td>
								<td class="TDFormData">Poste</td>
								<td class="TDFormData" style="padding-left:20px;padding-right:10px;"><b>Nom : </b></td>
								<td class="TDFormData" style="border-bottom:dashed 1px #000000;" width="200">&nbsp;
								<? echo GetUnicData($TblPoste, "id_poste = ".$id_poste_fk, "nom_poste");?>
								</td>
							</tr>
						<?}
						if (!is_null($id_imprimante_fk)) {?>
							<tr>
								<td class="TDFormData"><? Checkbox("on");?></td>
								<td class="TDFormData">Imprimante</td>
								<td class="TDFormData" style="padding-left:20px;padding-right:10px;"><b>Nom : </b></td>
								<td class="TDFormData" style="border-bottom:dashed 1px #000000;" width="200">&nbsp;
								<? echo GetUnicData($TblCLTImprim, "id_imprimante = ".$id_imprimante_fk, "nom_imprimante");?>
								</td>
							</tr>
						<?}
						if (!is_null($id_element_reseau_fk)) {?>
							<tr>
								<td class="TDFormData"><? Checkbox("on");?></td>
								<td class="TDFormData">Élement réseau</td>
								<td class="TDFormData" style="padding-left:20px;padding-right:10px;"><b>Nom : </b></td>
								<td class="TDFormData" style="border-bottom:dashed 1px #000000;" width="200">&nbsp;
								<? echo GetUnicData($TblElementReseau, "id_element_reseau = ".$id_element_reseau_fk, "libelle_element");?>
								</td>
							</tr>
						<?}?>
						</table>
					</td>
				</tr>
				<?=$FormSeparator;?>
				<tr>
					<td class="TDFormTitre">Date demande</td>
					<td colspan="2" class="TDFormData">
						<table width="100%" border="0" cellspacing="0" cellpadding="0">
							<tr>
								<td class="TDFormData"><?=$date_demande;?></td>
								<td class="TDFormTitre" align="right">Site géographique&nbsp;:&nbsp;</td>
								<td class="TDFormData" style="border-bottom:dashed 1px #000000;" width="200" align="center"><?=$site_geographique;?></td>	
							</tr>
						</table>
					</td>								
				</tr><tr>
					<td class="TDFormTitre">Service</td>
					<td colspan="2" class="TDFormData">
						<table width="100%" border="0" cellspacing="0" cellpadding="0">
							<tr>
								<td class="TDFormData"><? if (!is_null($id_service_fk)) echo GetUnicData($TblService, "id_service = ".$id_service_fk, "nom_service"); ?></td>
								<td class="TDFormTitre" align="right">Lieu d'intervention&nbsp;:&nbsp;</td>
								<td class="TDFormData" style="border-bottom:dashed 1px #000000;" width="200" align="center"><?=$lieu_intervention;?></td>
							</tr>
						</table>
					</td>
				</tr><tr>
					<td class="TDFormTitre">Demandeur</td>
					<td colspan="2" class="TDFormData">
						<table width="100%" border="0" cellspacing="0" cellpadding="0">
							<tr>
								<td class="TDFormData"><?=$demandeur;?></td>
								<td class="TDFormTitre" align="right">Demandeur AXN&nbsp;:&nbsp;</td>
								<td class="TDFormData" style="border-bottom:dashed 1px #000000;" width="200" align="center"><?=$demandeur_axn;?></td>
							</tr>
						</table>
					</td>
				</tr>
				<?=$FormSeparator;?>
				<tr>
					<td class="TDFormTitre">Problème</td>
					<td colspan="2">
						<table width="100%" border="0" cellspacing="02" cellpadding="0">
							<tr>
								<td class="TDFormData"><? if ($probleme == "Mineur" || $id_demande_tache == "") { Checkbox("on"); } else { Checkbox("off"); } ?>&nbsp;Mineur</td>
								<td class="TDFormData"><? if ($probleme == "Majeur") { Checkbox("on"); } else { Checkbox("off"); } ?>&nbsp;Majeur</td>
								<td class="TDFormData"><? if ($probleme == "Bloquant") { Checkbox("on"); } else { Checkbox("off"); } ?>&nbsp;Bloquant</td>
								<td class="TDFormData"><? if ($probleme == "Préventif") { Checkbox("on"); } else { Checkbox("off"); } ?>&nbsp;Préventif</td>
							</tr>
						</table>		
				</tr><tr>
					<td class="TDFormTitre" _valign="top" align="center">Description<br>de la<br>demande</td>
					<td class="TDFormData" style="border:dashed 1px #000000;height:150px;padding:5px;" valign="top"><?=nl2br($description_tache);?>&nbsp;</td>
				</tr>
				<?=$FormSeparator;?>
				<tr>
					<td colspan="2" class="TDFormTitre">État <div align="center" style="font-size:16px;"><? if (!is_null($id_etat_fk)) echo GetUnicData($TblListe, "id_liste = ".$id_etat_fk, "libelle"); ?></div></td>
				</tr>
			</table>
			<br>
<?
		WriteBoxData2End();
		// / Cadre de demande d'intervention
?>

			<br>
<?
////////////////                               COMPTES RENDUS 					////////////////
		$query = "SELECT * FROM ".$TblIntervention." INNER JOIN ".$TblDemandeInter." ON id_demande_tache = id_demande_tache_fk WHERE id_demande_tache = ".$id_demande_tache;
		$result_cr = mysql_query($query);
		while ($data_cr = mysql_fetch_array($result_cr)){
			$id_demande_tache 			= $data_cr["id_demande_tache"];
			$id_intervention 			= $data_cr["id_intervention"];
			$id_client_fk				= $data_cr["id_client_fk"];
			$num_tache_client			= $data_cr["num_tache_client"];
			$num_intervention_demande	= $data_cr["num_intervention_demande"];
			$id_poste_fk 				= $data_cr["id_poste_fk"];
			$id_imprimante_fk 			= $data_cr["id_imprimante_fk"];
			$id_element_reseau_fk 		= $data_cr["id_element_reseau_fk"];
			$date_demande 				= dateUStoFR($data_cr["date_demande"]);
			$demandeur 					= $data_cr["demandeur"];
			$id_service_fk 				= $data_cr["id_service_fk"];
			$probleme    				= $data_cr["probleme"];
			$description_tache			= $data_cr["description_tache"];
			$sujet     					= $data_cr["sujet"];
			$id_client_logiciel_fk 		= $data_cr["id_client_logiciel_fk"];
			$sujet_install				= $data_cr["sujet_install"];
			$sujet_maintenance			= $data_cr["sujet_maintenance"];
			$sujet_formation			= $data_cr["sujet_formation"];
			$compte_rendu     			= $data_cr["compte_rendu"];
			$date_realisation 			= dateUStoFR($data_cr["date_realisation"]);
			$id_etat_fk 				= $data_cr["id_etat_fk"];
			
			if (substr($data_cr["temps_intervention"], 0, 1) == "-"){
				$temps 						= substr($data_cr["temps_intervention"], 0, 6);
			}else{
				$temps 						= substr($data_cr["temps_intervention"], 0, 5);
			}
			
			$temps						= str_replace(":", " h ", $temps);
			$temps_trajet 				= substr($data_cr["temps_trajet"], 0, 5);
			$temps_trajet				= str_replace(":", "h", $temps_trajet);
			
			$validation_adm_client		= $data_cr["validation_adm_client"];
			$num_affaire				= $data_cr["num_affaire"];
			$pieces_vente				= $data_cr["pieces_vente"];
			$lieu_intervention			= $data_cr["lieu_intervention"];
			$site_geographique			= $data_cr["site_geographique"];
			$titre						= $data_cr["titre"];
			$demandeur_axn				= $data_cr["demandeur_axn"];
			
			$SousTitreRubIntervention	= " Compte-rendu d'intervention  N°".$num_tache_client." - ".$num_intervention_demande;
			
			$MsgErr = "";
			
			WriteBoxData2Begin("", "&nbsp;".strtoupper($SousTitreRubIntervention), "center", "", "", "");
?>
			<table width="100%" border="0" cellspacing="02" cellpadding="0" class="TDDataListTacheTerminee">
				<tr>
					<td class="TDFormData" valign="top" width="100%" style="border:dashed 1px #000000;height:180px;padding:5px;background:#FFFFFF;"><?=nl2br($compte_rendu);?>&nbsp;</td>
					<td valign="top">
						<table border="0" cellspacing="02" cellpadding="02" style="border-left:solid 1px #E0AD37;">
							<tr>
								<td class="TDFormTitre">Intervenant(s)</td>
							</tr><tr>
								<td class="TDFormData" nowrap style="border-bottom:solid 1px #E0AD37;">
<?
									if ($id_intervention != ""){
										$query = "SELECT * FROM ".$TblIntervenant." LEFT JOIN ".$TblInterTache." ON id_intervenant_fk = id_intervenant WHERE id_intervention_fk = ".$id_intervention." ORDER BY nom, prenom";
										$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
										while ($data = mysql_fetch_array($result)){
											echo $data["prenom"]." ".strtoupper($data["nom"])."<br>";
										}
									}
?>
								<br><br>&nbsp;
								</td>
							</tr><tr>
								<td class="TDFormTitre" nowrap>Date d'intervention</td>
							</tr><tr>
								<td class="TDFormData" style="border-bottom:solid 1px #E0AD37;"><?=$date_realisation;?><br>&nbsp;</td>
							</tr><tr>
								<td class="TDFormTitre" nowrap>N° d'affaire</td>
							</tr><tr>
								<td class="TDFormData"><?=$num_affaire;?></td>
							</tr>
						</table>
					</td>
				</tr><tr>
					<td colspan="2">
						<table border="0" cellspacing="02" cellpadding="02" width="100%" style="border-top:solid 1px #E0AD37;">
							<tr>
								<td class="TDFormTitre" valign="top" _width="20%">Sujet de l'intervention</td>
								<td class="TDFormData" colspan="3">
									<table width="100%" border="0" cellspacing="02" cellpadding="0">
										<tr>
											<td class="TDFormData">
												<? if ($sujet == "Matériel") { Checkbox("on"); } else { Checkbox("off"); } ?>&nbsp;Matériel<br>
												<? if ($sujet == "Réseau") { Checkbox("on"); } else { Checkbox("off"); } ?>&nbsp;Réseau<br>
												<? if ($sujet == "Logiciel") { Checkbox("on"); } else { Checkbox("off"); } ?>&nbsp;Logiciel
<?
												if (!is_null($id_client_logiciel_fk)) {
													$query = "SELECT libelle, nom_logiciel, id_client_logiciel FROM ".$TblCLTLogiciel." LEFT JOIN ".$TblLogiciel." ON id_logiciel = id_logiciel_fk LEFT JOIN ".$TblListe." ON id_liste = id_editeur_fk ".$SQL_WhereClient." ORDER BY libelle";
													$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
													while ($data = mysql_fetch_array($result))
													{
														if ($data["id_client_logiciel"] == $id_client_logiciel_fk) { echo " : ".$data["libelle"]." ".$data["nom_logiciel"]; }
													}
												}
?>
												<br>
												<? if ($sujet == "Utilisateur") { Checkbox("on"); } else { Checkbox("off"); } ?>&nbsp;Utilisateur
											</td>
											<td class="TDFormData" valign="top">
												<? if ($sujet_install == 1) { Checkbox("on"); } else { Checkbox("off"); } ?>&nbsp;Installation<br>
												<? if ($sujet_maintenance == 1) { Checkbox("on"); } else { Checkbox("off"); } ?>&nbsp;Maintenance<br>
												<? if ($sujet_formation == 1) { Checkbox("on"); } else { Checkbox("off"); } ?>&nbsp;Formation<br>
											</td>
										</tr>
									</table>		
								</td>
							</tr>
						</table>
					</td>
				</tr><tr>
					<td colspan="2" class="TDFormData" style="border-top:solid 1px #E0AD37;height:30px;"><b>Pièce(s) de vente associée(s) : </b><?=$pieces_vente;?></td>
				</tr><tr>
					<td colspan="2">
						<table border="0" cellspacing="02" cellpadding="02" width="100%" style="border-top:solid 1px #E0AD37;">
							<tr>
								<td class="TDFormTitre" width="80%" height="70" valign="top">Suites à donner :</td>
								<td class="TDFormData" style="border-left:solid 1px #E0AD37;" valign="top">&nbsp;</td>
								<td class="TDFormData" width="20%" valign="top">
									<b>Temps passé :</b><br><br>
									<div align="center" style="font-size:16px;"><?=$temps;?></div>
									<div align="center" style="font-size:9px;">dont <?php echo $temps_trajet;?> de trajet</div>
								</td>
							</tr>
						</table>
					</td>
				</tr>
			</table>
<?
			WriteBoxData2End();
		}
////////////////                               COMPTES RENDUS 					////////////////
?>

			<table width="100%">
				<tr>
					<td class="TDFormTitre">Signature du technicien :</td>
					<td class="TDFormTitre" align="right">Signature du client :</td>
				</tr>
			</table>
		</td>
	</tr>
</table>

<?
getPrintFoother();	// Pied de page de la page d'impresison
?>
<? include "inc/bas_pop.php"; ?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.print();
//-->
</SCRIPT>