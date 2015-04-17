<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Liste des demandes d'intervention", "img_titre_tache.gif");

$id_tache 				= $_GET["id_tache"];
$id_poste_fk 			= $_GET["id_poste"];
$id_imprimante_fk 		= $_GET["id_imprimante"];
$id_element_reseau_fk 	= $_GET["id_element_reseau"];

// -- validation du formulaire de demande d'intervention --------------------------------------
if ($_POST["submit"] != "") {
	switch ($_POST["type_materiel"]) {
		case 0 :
			$id_poste_fk 			= "NULL";
			$id_imprimante_fk 		= "NULL";
			$id_element_reseau_fk	= "NULL";
			$Materiel				= "Parc général";
			break;
		case 1 :
			$id_poste_fk 			= $_POST["id_poste_fk"];
			$id_imprimante_fk 		= "NULL";
			$id_element_reseau_fk	= "NULL";
			$Materiel				= "Poste - ".GetUnicData($TblPoste, "id_poste = ".$id_poste_fk, "nom_poste");
			break;
		case 2 :
			$id_poste_fk 			= "NULL";
			$id_imprimante_fk 		= $_POST["id_imprimante_fk"];
			$id_element_reseau_fk	= "NULL";
			$Materiel				= "Imprimante - ".GetUnicData($TblCLTImprim, "id_imprimante = ".$id_imprimante_fk, "nom_imprimante");
			break;
		case 3 :
			$id_poste_fk 			= "NULL";
			$id_imprimante_fk 		= "NULL";
			$id_element_reseau_fk	= $_POST["id_element_reseau_fk"];
			$Materiel				= "Imprimante - ".GetUnicData($TblElementReseau, "id_element_reseau = ".$id_element_reseau_fk, "libelle_element");
			break;
		default :
			$id_poste_fk 			= "NULL";
			$id_imprimante_fk 		= "NULL";
			$id_element_reseau_fk	= "NULL";
			$Materiel				= "Parc général";
			break;
	}
	
	if ($_POST["date_demande"] 		== "") { $date_demande 		= "NULL"; } else { $date_demande 		= "'".dateFRtoUS($_POST["date_demande"])."'";	}
	if ($_POST["id_service_fk"] 	== "") { $id_service_fk 	= "NULL"; } else { $id_service_fk 		= $_POST["id_service_fk"]; 						}
	
	if ($Log_ClientComplexe == 1) {	// on est en mode Admin/User chez le client
		if ($_POST["validation_adm_client"] == "") { $validation_adm_client = "0"; } else { $validation_adm_client = $_POST["validation_adm_client"]; }
	} else { $validation_adm_client = 1; }
	
	// mise à jour --------------------------------------------------------------------------
	if ( $id_tache != "") {
		// récupération de l'information : la demande avait-elle été déjà validée ou non ?
		$validation_adm_client_BDD = GetUnicData($TblTache, "id_tache = ".$id_tache, "validation_adm_client");
		
		$query = 	"UPDATE ".$TblTache." SET id_poste_fk = ".$id_poste_fk.", id_imprimante_fk = ".$id_imprimante_fk.", id_element_reseau_fk = ".$id_element_reseau_fk. 
					", date_demande = ".$date_demande.", demandeur = '".$_POST["demandeur"]."', id_service_fk = ".$id_service_fk.
					", lieu_intervention = '".$_POST["lieu_intervention"]."', site_geographique = '".$_POST["site_geographique"]."'".
					", probleme = '".$_POST["probleme"]."', description_tache = '".$_POST["description_tache"]."', demandeur_axn = '".$_POST["demandeur_axn"]."'".
					", titre = '".$_POST["titre"]."', validation_adm_client = ".$validation_adm_client.
					" WHERE id_tache = ".$id_tache;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
		
		// envoi du mail ----------
		
		// 1 seule possibilité pour l'envoi de mail :
		//		1. le client est en mode complexe (Admin client + user client) 	: mail envoyée à AXN
		//			(si la demande n'était pas validée et qu'elle est validée maintenant)
		if ($validation_adm_client == 1) {
			if (is_null($validation_adm_client_BDD) || $validation_adm_client_BDD == "" || $validation_adm_client_BDD == 0 || $validation_adm_client_BDD == "0") {
				SendMailTache2("AXN", $CST_EmailAXN, $TblClient, $TblTache, $Log_id_client, $id_tache, $Materiel, $_POST["date_demande"], $_POST["demandeur"], $_POST["demandeur_axn"], $_POST["titre"], $_POST["site_geographique"], $_POST["lieu_intervention"], $Service, $_POST["probleme"], $_POST["description_tache"]);
			}
		}
		// /envoi du mail ----------
		if ($validation_adm_client == 2)
		{
			$query =	"UPDATE ".$TblTache." SET id_etat_fk = ".id_annule_interne." WHERE id_tache = ".$id_tache." AND isnull(id_etat_fk)";
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
		else
		{
			$query =	"UPDATE ".$TblTache." SET id_etat_fk = NULL WHERE id_tache = ".$id_tache." AND id_etat_fk = ".id_annule_interne;
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
	}
	// /mise à jour -------------------------------------------------------------------------
	
	// ajout --------------------------------------------------------------------------------
	else {
		// récupération du dernier num_tache_client pour incrémentation
		//		si le client a au moins 1 tache en BDD, on incrémente, sinon on commence à 1
		if (GetRecordCount($TblTache, " id_client_fk = ".$Log_id_client) > 0) {
			$num_tache_client = GetUnicData($TblTache, " id_client_fk = ".$Log_id_client, "MAX(num_tache_client)") + 1;
		} else {
			$num_tache_client = 1;
		}
		
		$query = 	"INSERT INTO ".$TblTache." (id_client_fk, num_tache_client, id_poste_fk, id_imprimante_fk, id_element_reseau_fk, date_demande, demandeur, id_service_fk, lieu_intervention, site_geographique, probleme, description_tache, validation_adm_client, demandeur_axn, titre)
					 VALUES(".$Log_id_client.", ".$num_tache_client.", ".$id_poste_fk.", ".$id_imprimante_fk.", ".$id_element_reseau_fk.", ".$date_demande.", '".$_POST["demandeur"]."', ".$id_service_fk.", '".$_POST["lieu_intervention"]."', '".$_POST["site_geographique"]."', '".$_POST["probleme"]."', '".$_POST["description_tache"]."', ".$validation_adm_client.", '".$_POST["demandeur_axn"]."', '".$_POST["titre"]."')";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_tache = mysql_insert_id();
		
		if ($_SERVER['QUERY_STRING'] != "") $QueryString = "&";
		$RedirectFile = $FileName.$QueryString."id_tache=".$id_tache;
		
		// envoi du mail ----------
		
		// 2 possibilités :
		//		1. le client est en mode complexe (Admin client + user client) 	: mail envoyée à l'Admin client pour validation
		//		2. le client est en mode simple (user client uniquement) 		: mail envoyée à AXN
		
		if ($validation_adm_client == 1) { $MailTo = $CST_EmailAXN; $Format =  "AXN"; }
		else {
			$MailTo = GetUnicData($TblClient, " id_client = ".$Log_id_client, "mail_adm_client");
			if (is_null($MailTo) || $MailTo == "") { $MailTo = $CST_EmailAXN; $Format =  "AXN"; } else { $Format =  ""; }
		}
		
		if ($_POST["id_service_fk"] != "") {
			$Service = GetUnicData($TblService, "id_service = ".$id_service_fk, "nom_service");
		}
		
		//if ($_POST["chk_envoi_mail"] == "1") {		// la case à cochée "Envoyer l'intervention par mail" n'a pas été décochée
		//	SendMailTache2($Format, $MailTo, $TblClient, $TblTache, $Log_id_client, $id_tache, $Materiel, $_POST["date_demande"], $_POST["demandeur"], $_POST["demandeur_axn"], $_POST["titre"], $_POST["site_geographique"], $_POST["lieu_intervention"], $Service, $_POST["probleme"], $_POST["description_tache"]);
		//}
		
		// /envoi du mail ----------
	}
	// /ajout -------------------------------------------------------------------------------
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "<?=$RedirectFile;?>";
//-->
</SCRIPT>
<?
// -- /validation du formulaire de demande d'intervention -------------------------------------
}


// -- validation du formulaire de compte-rendu -----------------------------------------------
//if ($_POST["submit2"] != "")
if ($_POST["hid_frm2"])
{
	if ($_POST["id_intervenant_fk"] 	== "") { $id_intervenant_fk 	= "NULL"; } else { $id_intervenant_fk 		= $_POST["id_intervenant_fk"]; 						}
	if ($_POST["date_realisation"] 		== "") { $date_realisation 		= "NULL"; } else { $date_realisation 		= "'".dateFRtoUS($_POST["date_realisation"])."'";	}
	if ($_POST["id_etat_fk"] 			== "") { $id_etat_fk 			= "NULL"; } else { $id_etat_fk 				= $_POST["id_etat_fk"]; 							}
	if ($_POST["id_client_logiciel_fk"] == "") { $id_client_logiciel_fk = "NULL"; } else { $id_client_logiciel_fk 	= $_POST["id_client_logiciel_fk"]; 					}
	if ($_POST["temps_H"] == "" && $_POST["temps_M"] == "") { $temps 	= "NULL"; 
	} else {
		$heure 	= (empty($_POST["temps_H"])) ? "00" : $_POST["temps_H"];
		$minute = (empty($_POST["temps_M"])) ? "00" : $_POST["temps_M"];
		$temps 	= "'".$heure.":".$minute."'";
	}
	if ($_POST["sujet_install"] 		== "") { $sujet_install 		= "0"; 	  } else { $sujet_install 		= "1"; }
	if ($_POST["sujet_maintenance"] 	== "") { $sujet_maintenance 	= "0"; 	  } else { $sujet_maintenance 	= "1"; }
	if ($_POST["sujet_formation"] 		== "") { $sujet_formation 		= "0"; 	  } else { $sujet_formation 	= "1"; }
	if ($_POST["commentaire_axn"] 		== "") { $commentaire_axn 		= "NULL"; } else { $commentaire_axn 	= $_POST["commentaire_axn"]; }
	
	// mise à jour
	$query = 	"UPDATE ".$TblTache." SET id_intervenant_fk = ".$id_intervenant_fk.", date_realisation = ".$date_realisation.
				", sujet = '".$_POST["sujet"]."', id_client_logiciel_fk = ".$id_client_logiciel_fk.
				", sujet_install = ".$sujet_install.", sujet_maintenance = ".$sujet_maintenance.", sujet_formation = ".$sujet_formation.
				", compte_rendu = '".$_POST["compte_rendu"]."', id_etat_fk = ".$id_etat_fk.", temps = ".$temps.", num_affaire = '".$_POST["num_affaire"]."', pieces_vente = '".$_POST["pieces_vente"]."', commentaire_axn = '".$commentaire_axn."' WHERE id_tache = ".$id_tache;
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$RedirectFile = $FileName;
	
	// mise à jour des intervenants (qui sont maintenant dans une table séparée => plusieurs intervenants par intervention)
	$query = "SELECT * FROM ".$TblIntervenant." ORDER BY nom, prenom";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		
		if ($_POST["del_".$data["id_intervenant"]] == "supprimer")											// intervenant non reçu => suppression
		{
			$query = "DELETE FROM ".$TblInterTache." WHERE id_intervenant_fk = ".$data["id_intervenant"]." AND id_tache_fk = ".$id_tache;
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
		else
		{
			$heure_inter_site		= (empty($_POST["H_site_".$data["id_intervenant"]])) ? "00" : $_POST["H_site_".$data["id_intervenant"]];
			$minute_inter_site		= (empty($_POST["M_site_".$data["id_intervenant"]])) ? "00" : $_POST["M_site_".$data["id_intervenant"]];
			$temps_inter_site		= "'".$heure_inter_site.":".$minute_inter_site."'";
			$heure_inter_bureau		= (empty($_POST["H_bureau_".$data["id_intervenant"]])) ? "00" : $_POST["H_bureau_".$data["id_intervenant"]];
			$minute_inter_bureau	= (empty($_POST["M_bureau_".$data["id_intervenant"]])) ? "00" : $_POST["M_bureau_".$data["id_intervenant"]];
			$temps_inter_bureau		= "'".$heure_inter_bureau.":".$minute_inter_bureau."'";
			
			$query = 	"UPDATE ".$TblInterTache." SET temps_intervention_site =".$temps_inter_site.", temps_intervention_bureau =".$temps_inter_bureau."
						WHERE id_intervenant_fk = ".$data["id_intervenant"]." AND id_tache_fk = ".$id_tache;
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
	}
	if ($_POST["new_intervenant"] != "")		// nouveau intervenant reçu
	{
	// s'il n'existe pas déjà, on l'ajoute
		if (GetRecordCount($TblInterTache, "id_intervenant_fk = ".$_POST["new_intervenant"]." AND id_tache_fk = ".$id_tache) == 0)
		{
			$query = "INSERT INTO ".$TblInterTache." (id_intervenant_fk, id_tache_fk)
					 VALUES(".$_POST["new_intervenant"].", ".$id_tache.")";
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
	}
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "<?=$RedirectFile;?>";
//-->
</SCRIPT>
<?
// -- /validation du formulaire de compte-rendu -----------------------------------------------
}

if ( $id_tache != "")
{
	$query = "SELECT * FROM ".$TblTache." WHERE id_tache = ".$id_tache;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_tache 				= $data["id_tache"];
		$num_tache_client		= $data["num_tache_client"];
		$id_poste_fk 			= $data["id_poste_fk"];
		$id_imprimante_fk 		= $data["id_imprimante_fk"];
		$id_element_reseau_fk 	= $data["id_element_reseau_fk"];
		$date_demande 			= dateUStoFR($data["date_demande"]);
		$demandeur 				= $data["demandeur"];
		$id_service_fk 			= $data["id_service_fk"];
		$probleme    			= $data["probleme"];
		$description_tache		= $data["description_tache"];
		$id_intervenant_fk 		= $data["id_intervenant_fk"];
		$sujet     				= $data["sujet"];
		$id_client_logiciel_fk 	= $data["id_client_logiciel_fk"];
		$sujet_install			= $data["sujet_install"];
		$sujet_maintenance		= $data["sujet_maintenance"];
		$sujet_formation		= $data["sujet_formation"];
		$compte_rendu     		= $data["compte_rendu"];
		$date_realisation 		= dateUStoFR($data["date_realisation"]);
		$id_etat_fk 			= $data["id_etat_fk"];
		$temps 					= substr($data["temps"], 0, 5);
		$temps_H				= substr($data["temps"], 0, 2);
		$temps_M				= substr($data["temps"], 3, 2);
		$validation_adm_client	= $data["validation_adm_client"];
		$num_affaire			= $data["num_affaire"];
		$pieces_vente			= $data["pieces_vente"];
		$lieu_intervention		= $data["lieu_intervention"];
		$site_geographique		= $data["site_geographique"];
		$commentaire_axn		= $data["commentaire_axn"];
		$demandeur_axn			= $data["demandeur_axn"];
		$titre					= $data["titre"];

		$MsgErr = "";
	}
	else
	{
		$MsgErr = "<div align=\"center\" class=\"BOErr\">Erreur</div>";
	}
	
	$SousTitreRub = " Modification de la demande d'intervention N°".$num_tache_client;
}
else
{
	$date_demande 	= date("d/m/Y");	// format dd/mm/aaaa
	$probleme 		= "Mineur";
	$SousTitreRub 	= " Création d'une demande d'intervention";
	
	if ($id_poste_fk 			!= "") { $SousTitreRub .= " pour le poste : ".GetUnicData($TblPoste, "id_poste = ".$id_poste_fk, "nom_poste")." - <a href=\"clt_poste_frm.php?id_poste=".$id_poste_fk."\">Retour poste</a>"; }
	if ($id_imprimante_fk 		!= "") { $SousTitreRub .= " pour l'imprimante : ".GetUnicData($TblCLTImprim, "id_imprimante = ".$id_imprimante_fk, "nom_imprimante")." - <a href=\"clt_imprimante.php?id_imprimante=".$id_imprimante_fk."\">Retour imprimante</a>"; }
	if ($id_element_reseau_fk 	!= "") { $SousTitreRub .= " pour l'élément réseau : ".GetUnicData($TblElementReseau, "id_element_reseau = ".$id_element_reseau_fk, "libelle_element")." - <a href=\"clt_element_reseau.php?id_element_reseau=".$id_element_reseau_fk."\">Retour élément réseau</a>"; }
}

$FormSeparator = "<tr><td colspan=\"10\" style=\"border-top:solid 1px #E0AD37;\"><img src=\"img/_.gif\"></td></tr>";
?>

<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td align="right"><a href="clt_tache_print.php?id_tache=<?=$id_tache;?>" onclick="return verif_heures();" target="_blank">Format imprimable&nbsp;<img src="img/ico_tache_imprimante.gif" align="absmiddle" alt="Imprimer la fiche d'intervention" border="0"></a></td>
	</tr>
</table>

<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0" _style="border:solid 1px Red;">
	<tr>
		<td>
<?
		// Formulaire de demande d'intervention
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub, "", "ico_new.gif", "Nouvelle demande d'intervention", "self.location.href='".$ShortFileName."'");
?>
			<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
			<table width="100%" border="0" cellspacing="02" cellpadding="0" _style="border:solid 1px green;">
				<tr>
					<td class="TDFormTitre" valign="top">Titre de l'intervention</td>
					<td class="TDFormData"><input type="text" name="titre" size="40" value="<?=$titre;?>"></td>
				</tr>
				<?=$FormSeparator;?>
				<tr>
					<td class="TDFormTitre" valign="top">Type de matériel concerné</td>
					<td class="TDFormData">
						<table border="0" cellspacing="02" cellpadding="0">
							<tr>
								<td class="TDFormData"><input type="radio" name="type_materiel" id="type_materiel_0" value="0" onclick="ShowMaterialList();"<? if ((is_null($id_poste_fk) && is_null($id_imprimante_fk) && is_null($id_element_reseau_fk)) || $id_tache == "") { ?> checked<? } ?>></td>
								<td class="TDFormData">Parc en général</td>
								<td class="TDFormData">&nbsp;</td>
							</tr><tr>
								<td class="TDFormData"><input type="radio" name="type_materiel" id="type_materiel_1" value="1" onclick="ShowMaterialList();"<? if (!is_null($id_poste_fk)) { ?> checked<? } ?>></td>
								<td class="TDFormData">Poste</td>
								<td class="TDFormData">
									<select name="id_poste_fk" disabled _style="visibility:hidden;">
										<option value="">Choisissez un poste</option>
										<option value="">----------------------------------------</option>
<?
$query = "SELECT * FROM ".$TblPoste.$SQL_WhereClient." ORDER BY nom_poste";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_poste"] == $id_poste_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
										<option value="<?= $data["id_poste"]; ?>"<?=$Selected;?>><?= $data["nom_poste"]; ?></option>
<?
}
?>
									</select>
								</td>
							</tr><tr>
								<td class="TDFormData"><input type="radio" name="type_materiel" id="type_materiel_2" onclick="ShowMaterialList();" value="2"<? if (!is_null($id_imprimante_fk)) { ?> checked<? } ?>></td>
								<td class="TDFormData">Imprimante</td>
								<td class="TDFormData">
									<select name="id_imprimante_fk" disabled _style="visibility:hidden;">
										<option value="">Choisissez une imprimante</option>
										<option value="">----------------------------------------</option>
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
									</select>
								</td>
							</tr><tr>
								<td class="TDFormData"><input type="radio" name="type_materiel" id="type_materiel_3" onclick="ShowMaterialList();" value="3"<? if (!is_null($id_element_reseau_fk)) { ?> checked<? } ?>></td>
								<td class="TDFormData">Élement réseau</td>
								<td class="TDFormData">
									<select name="id_element_reseau_fk" disabled _style="visibility:hidden;">
										<option value="">Choisissez un élément réseau</option>
										<option value="">----------------------------------------</option>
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
									</select>
								</td>
							</tr>
						</table>
					</td>
				</tr>
				<?=$FormSeparator;?>
				<tr>
					<td class="TDFormTitre">Date demande</td>
					<td colspan="2">
						<table width="100%" border="0" cellspacing="0" cellpadding="0">
							<tr>
								<td>
									<input type="text" name="date_demande" size="10" value="<?=$date_demande;?>"<?SetDateInput();?>><?Descript("jj/mm/aaaa");?>		
								</td><td class="TDFormTitre" align="right">
										Site géographique&nbsp;<input type="text" name="site_geographique" size="40" value="<?=$site_geographique;?>">
								</td>
							</tr>
						</table>
					</td>
				</tr><tr>
					<td class="TDFormTitre">Service</td>
					<td colspan="2">
						<table width="100%" border="0" cellspacing="0" cellpadding="0">
							<tr>
								<td>
									<select name="id_service_fk"  _style="visibility:hidden;">
										<option value="">Choisissez un service</option>
										<option value="">----------------------------------------</option>
<?
$query = "SELECT * FROM ".$TblService.$SQL_WhereClient." ORDER BY nom_service";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_service"] == $id_service_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
										<option value="<?= $data["id_service"]; ?>"<?=$Selected;?>><?= $data["nom_service"]; ?></option>
<?
}
?>
							</select>
							</td>
								<td class="TDFormTitre" align="right">Lieu d'intervention&nbsp;<input type="text" name="lieu_intervention" size="40" value="<?=$lieu_intervention;?>"></td>
							</tr>
						</table>
					</td>
				</tr><tr>
					<td class="TDFormTitre">Demandeur</td>
					<td colspan="2">
						<table width="100%" border="0" cellspacing="0" cellpadding="0">
							<tr>
								<td><input type="text" name="demandeur" _size="10" value="<?=$demandeur;?>"></td>
								<td class="TDFormTitre" align="right">Demandeur AXN&nbsp;<input type="text" name="demandeur_axn" size="40" value="<?=$demandeur_axn;?>"></td>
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
								<td class="TDFormData"><input type="radio" name="probleme" id="probleme_1" value="Mineur"<? if ($probleme == "Mineur" || $id_tache == "") { ?> checked<? } ?>>Mineur</td>
								<td class="TDFormData"><input type="radio" name="probleme" id="probleme_2" value="Majeur"<? if ($probleme == "Majeur") { ?> checked<? } ?>>Majeur</td>
								<td class="TDFormData"><input type="radio" name="probleme" id="probleme_3" value="Bloquant"<? if ($probleme == "Bloquant") { ?> checked<? } ?>>Bloquant</td>
								<td class="TDFormData"><input type="radio" name="probleme" id="probleme_4" value="Préventif"<? if ($probleme == "Préventif") { ?> checked<? } ?>>Préventif</td>
							</tr>
						</table>		
				</tr><tr>
					<td class="TDFormTitre" valign="top">Description<div class="TDFormData" style="font-size:10px;">Notez ici la description détaillée du problème</div></td>
					<td class="TDFormData"><textarea cols="79" rows="4" name="description_tache"><?=$description_tache;?></textarea></td>
				</tr>
<?
if ($Log_ClientADM == 1)	// on est en mode Admin/User chez le client
{
?>
				<?=$FormSeparator;?>
				<tr>
					<td class="TDFormTitre" colspan="2"><input type="radio" name="validation_adm_client" value="1"<? if ($validation_adm_client == 1) { ?> checked<? } ?> <? if ($Log_ClientADM == 0){?>onclick="alert('Seul un administrateur peut valider ou non la demande');return false;"<? } ?>>Demande validée par l'administrateur</td>
				</tr><tr>
					<td class="TDFormTitre" colspan="2"><input type="radio" name="validation_adm_client" value="2"<? if ($validation_adm_client == 2) { ?> checked<? } ?> <? if ($Log_ClientADM == 0){?>onclick="alert('Seul un administrateur peut valider ou non la demande');return false;"<? } ?>>Demande refusée par l'administrateur</td>
				</tr><tr>
					<td class="TDFormTitre" colspan="2"><input type="radio" name="validation_adm_client" value="0"<? if ($validation_adm_client == 0) { ?> checked<? } ?> <? if ($Log_ClientADM == 0){?>onclick="alert('Seul un administrateur peut valider ou non la demande');return false;"<? } ?>>Demande non lue par l'administrateur
					<?Descript("<br>Tant que la demande n'est pas validée par l'administateur, elle n'est pas envoyée à AXN");?>
					</td>
				</tr>
<?
}
else
{
?>
						<input type="hidden" name="validation_adm_client" value="1">
<?
}
?>
			</table>
<?php
	if ($ReadOnly == "") {
?>
			<div align="center" style="padding-top:10px;">
				<div style="background-color:#FFEEC6;width:300px;height:40px;border:solid 1px #E0AD37;padding-top:8px;">
					<input type="checkbox" name="chk_envoi_mail" value="1" checked> Envoyer l'intervention par mail
				</div>
			</div>
<?php
	} else {
?>
					<input type="hidden" name="chk_envoi_mail" value="1">
<?php
}
?>
			<br>
<?
			WriteBTNForm(true, $ShortFileName);
?>
			</form>
<?
		WriteBoxData2End();
		// / Formulaire de demande d'intervention
?>

<?
if ($id_tache != "")
{
?>
<br>
			<form action="<?= $FileName ?>" method="post" name="frm2" onsubmit="return CheckForm2()">
			<input type="hidden" name="hid_frm2" value="1">
<?
		// Formulaire de compte-rendu d'intervention
		WriteBoxData2Begin("", "&nbsp; Compte rendu d'intervention", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="0" class="TDDataListTacheTerminee" _style="border:solid 1px green;">
				<tr>
					<td class="TDFormTitre" nowrap>Date d'intervention&nbsp;</td>
					<td><input type="text" name="date_realisation" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="10" value="<?=$date_realisation;?>" title="Double-cliquez pour inscrire la date du jour" onDblClick="this.value='<?=date("d/m/Y");?>';"><?Descript("jj/mm/aaaa");?></td>
					<td class="TDFormTitre" nowrap align="right">Lieu d'intervention</td>
					<td>
						<select name="site"  _style="visibility:hidden;" class="<?=$ClassForm;?>" <?=$Disabled;?>>
							<option value="">Site 1</option>
							<option value="">Site 2</option>
							<option value="">Site 3</option>
						</select>
					</td>
				</tr>
				<tr>
					<td colspan="4" align="center"><br>
						<table width="95%" border="0" cellspacing="0" cellpadding="2">
							<tr>
								<td align="center" valign="top" nowrap class="TDFormTitre"></td>
								<td class="TDFormTitre" valign="top" nowrap>&nbsp;&nbsp;Intervenants</td>
								<td class="TDFormTitre" valign="top" nowrap align="center">Sur site</td>
								<td class="TDFormTitre" valign="top" nowrap align="center">Au bureau</td>
							</tr>
							
<?
	$query = "SELECT * FROM ".$TblIntervenant." LEFT JOIN ".$TblInterTache." ON id_intervenant_fk = id_intervenant WHERE affichage = '1' AND id_tache_fk = ".$id_tache." ORDER BY nom, prenom";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$nb_intervenant = 0;
	while ($data = mysql_fetch_array($result))
	{
		$id_intervenant 	= $data["id_intervenant"];
		$H_site				= substr($data["temps_intervention_site"], 0, 2);
		$M_site				= substr($data["temps_intervention_site"], 3, 2);
		$H_bureau			= substr($data["temps_intervention_bureau"], 0, 2);
		$M_bureau			= substr($data["temps_intervention_bureau"], 3, 2);
		if ($id_intervenant == $data["id_intervenant"]) { $checked = " checked"; } else { $checked = ""; }
		$tbl_id_intervenant[$nb_intervenant] = $id_intervenant;
		$nb_intervenant++;
?>
							<tr onMouseOver="this.className='TDDataListTacheOver'" onMouseOut="this.className=''">
								<td align="center"><?if ($LogProfil == "ADM") {?><img src="img/Supprim.gif" onClick="frm2.del_<?= $id_intervenant; ?>.value='supprimer'; frm2.submit();">
								<input type="hidden" name="del_<?= $id_intervenant; ?>"><?}?>
								</td>
								<td class="TDFormData" nowrap><?= strtoupper($data["nom"])." ".$data["prenom"]; ?></td>
								<td class="TDFormData" align="center" nowrap>
								<input type="text" name="H_site_<?= $id_intervenant; ?>" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="1" maxlength="2" style="text-align:center;" value="<?=$H_site;?>" onKeyUp="heure(this.value);" <?if ($LogProfil == "ADM") {?>onFocus="this.value=''"<?}?> onBlur="if(this.value==''){this.value='00';add_time();}">
								h
								<input type="text" name="M_site_<?= $id_intervenant; ?>" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="1" maxlength="2" style="text-align:center;" value="<?=$M_site;?>" onKeyUp="minute(this.value);" <?if ($LogProfil == "ADM") {?>onFocus="this.value=''"<?}?> onBlur="if(this.value==''){this.value='00';add_time();}">
								</td>
								<td class="TDFormData" align="center" nowrap>
								<input type="text" name="H_bureau_<?= $id_intervenant; ?>" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="1" maxlength="2" style="text-align:center;" value="<?=$H_bureau;?>" onKeyUp="heure(this.value);" <?if ($LogProfil == "ADM") {?>onFocus="this.value=''"<?}?> onBlur="if(this.value==''){this.value='00';add_time();}">
								h
								<input type="text" name="M_bureau_<?= $id_intervenant; ?>" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="1" maxlength="2" style="text-align:center;" value="<?=$M_bureau;?>" onKeyUp="minute(this.value);" <?if ($LogProfil == "ADM") {?>onFocus="this.value=''"<?}?> onBlur="if(this.value==''){this.value='00';add_time();}">
								</td>
							</tr>
<?
	}
?>
							<tr>
								<td></td>
								<td>
									<select name="new_intervenant"  _style="visibility:hidden;" class="<?=$ClassForm;?>" <?=$Disabled;?> onChange="this.form.submit()">
										<option value="">Ajouter un intervenant</option>
<?
	$query = "SELECT * FROM ".$TblIntervenant." WHERE affichage = '1' ORDER BY nom, prenom";
	$result2 = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result2))
	{
?>
										<option value="<?= $data["id_intervenant"]; ?>"<?=$Selected;?>><?= strtoupper($data["nom"])." ".$data["prenom"]; ?></option>
<?	} ?>
									</select>
								</td>
								<td colspan="2" class="TDFormTitre" align="center">Total <input type="text" name="temps_H" class="<?=$ClassForm;?>" ReadOnly size="1" style="text-align:center;" value="<?=$temps_H;?>"> h <input type="text" name="temps_M" class="<?=$ClassForm;?>" ReadOnly size="1" style="text-align:center;" value="<?=$temps_M;?>"> min</td>
							</tr>
						</table><br>
					</td>
				</tr><tr>
					<td colspan="2"></td>
					<td class="TDFormTitre" valign="top" width="35%" align="right">Etat&nbsp;<br><br><br>N° d'affaire&nbsp;</td>
					<td valign="top">
						<select name="id_etat_fk"  _style="visibility:hidden;" class="<?=$ClassForm;?>" <?=$Disabled;?>>
							<option value="">Choisissez un état</option>
							<option value="">----------------------------------------</option>
<?
	$query = "SELECT * FROM ".$TblListe." WHERE famille = 'Etat_tache' ORDER BY ordre, libelle";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if ($data["id_liste"] == $id_etat_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
							<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
	}
?>
						</select><br><br>
						<input type="text" name="num_affaire" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="10" value="<?=$num_affaire;?>">
					</td>
				</tr>
				<?=$FormSeparator;?>
				<tr>
					<td class="TDFormTitre" valign="top" _width="20%">Sujet de l'intervention</td>
					<td class="TDFormData" colspan="3">
						<table width="100%" border="0" cellspacing="02" cellpadding="0">
							<tr>
								<td class="TDFormData">
									<input type="radio" name="sujet" id="sujet_1" onclick="ShowLogicielList('off');" value="Matériel"<? if ($sujet == "Matériel") { ?> checked<? } ?> <?=$Disabled;?>>Matériel<br>
									<input type="radio" name="sujet" id="sujet_2" onclick="ShowLogicielList('off');" value="Réseau"<? if ($sujet == "Réseau") { ?> checked<? } ?> <?=$Disabled;?>>Réseau<br>
									<input type="radio" name="sujet" id="sujet_3" onclick="ShowLogicielList('on');" value="Logiciel"<? if ($sujet == "Logiciel") { ?> checked<? } ?> <?=$Disabled;?>>Logiciel
									<select name="id_client_logiciel_fk" class="<?=$ClassForm;?>" <?=$Disabled;?>>
										<option value="">Choisissez un logiciel</option>
										<option value="">----------------------------------------</option>
<?
	$query = "SELECT libelle, nom_logiciel, id_client_logiciel FROM ".$TblCLTLogiciel." LEFT JOIN ".$TblLogiciel." ON id_logiciel = id_logiciel_fk LEFT JOIN ".$TblListe." ON id_liste = id_editeur_fk ".$SQL_WhereClient." ORDER BY libelle";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if ($data["id_client_logiciel"] == $id_client_logiciel_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
										<option value="<?= $data["id_client_logiciel"]; ?>"<?=$Selected;?>><?= $data["libelle"]." ".$data["nom_logiciel"]; ?></option>
<?
	}
?>
									</select><br>
									<input type="radio" name="sujet" id="sujet_4" onclick="ShowLogicielList('off');" value="Utilisateur"<? if ($sujet == "Utilisateur") { ?> checked<? } ?> <?=$Disabled;?>>Utilisateur
								</td>
								<td class="TDFormData" valign="top">
									<input type="checkbox" name="sujet_install" value="1"<? if ($sujet_install == 1) { ?> checked<? } ?> <?=$Disabled;?>>Installation<br>
									<input type="checkbox" name="sujet_maintenance" value="1"<? if ($sujet_maintenance == 1) { ?> checked<? } ?> <?=$Disabled;?>>Maintenance<br>
									<input type="checkbox" name="sujet_formation" value="1"<? if ($sujet_formation == 1) { ?> checked<? } ?> <?=$Disabled;?>>Formation<br>
								</td>
							</tr>
						</table>		
					</td>
				</tr><tr>
					<td class="TDFormTitre" valign="top" _width="20%" >Compte rendu<div class="TDFormData" style="font-size:10px;">Notez ici la résolution du problème et les propositions d'évolution éventuelles</div></td>
					<td class="TDFormData" valign="top" colspan="3"><textarea cols="79" rows="12" name="compte_rendu" class="<?=$ClassForm;?>" <?=$ReadOnly;?>><?=$compte_rendu;?></textarea></td>
				</tr><tr>
					<td class="TDFormTitre" valign="top" _width="20%" >Pièce(s) de vente associée(s)</td>
					<td class="TDFormData" valign="top" colspan="3"><input type="text" name="pieces_vente" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="100" value="<?=$pieces_vente;?>"><div class="TDFormData" style="font-size:10px;">Notez ici les N° de devis, de BL (...) qui concernent cette intervention</div></td>
				</tr>
<?
					if ($ReadOnly != "readonly") {
?>
					<td class="TDFormTitre" valign="top" _width="20%" ><a href="javascript:void(0)" onclick="if(frm2.commentaire_axn.style.display=='none'){frm2.commentaire_axn.style.display='';}else{frm2.commentaire_axn.style.display='none';}">Commentaire AXN</a></td>
					<td class="TDFormData" valign="top" colspan="3"><textarea cols="79" rows="4" name="commentaire_axn" class="<?=$ClassForm;?>" style="display:none;"><?=$commentaire_axn;?></textarea></td>
<?
}
?>
				</tr>
<?
if ($ReadOnly == "")
{
?>
				<tr>
					<td colspan="4" align="center"><br>
						<input type="submit" name="submit2" value="Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
						<input type="reset" name="reset2" value="Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
					<br>&nbsp;
					</td>
				</tr>
<?
}
?>
			</table>
<?
		WriteBoxData2End();
		// /Formulaire de compte-rendu d'intervention
?>
		</form>
<?
}
?>
			<br>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
ShowMaterialList();
<? if ($sujet == "Logiciel") { ?> ShowLogicielList("on");<? } ?>
function ShowMaterialList()
{
	if (frm.type_materiel_0.checked == true)
	{
		frm.id_poste_fk.disabled 			= true;
		frm.id_imprimante_fk.disabled 		= true;
		frm.id_element_reseau_fk.disabled 	= true;
	}
	if (frm.type_materiel_1.checked == true)
	{
		frm.id_poste_fk.disabled 			= false;
		frm.id_imprimante_fk.disabled 		= true;
		frm.id_element_reseau_fk.disabled 	= true;
	}
	if (frm.type_materiel_2.checked == true)
	{
		frm.id_poste_fk.disabled 			= true;
		frm.id_imprimante_fk.disabled 		= false;
		frm.id_element_reseau_fk.disabled 	= true;
	}
	if (frm.type_materiel_3.checked == true)
	{
		frm.id_poste_fk.disabled 			= true;
		frm.id_imprimante_fk.disabled 		= true;
		frm.id_element_reseau_fk.disabled 	= false;
	}
}

function ShowLogicielList(OnOff)
{
<?
	if ($LogProfil == "ADM")
	{
?>
	if (OnOff == "on") 	{ frm2.id_client_logiciel_fk.disabled = false; }
	else 				{ frm2.id_client_logiciel_fk.disabled = true; }
<?
	} else {
?>
	frm2.id_client_logiciel_fk.disabled = true;
<?
	}
?>
}

function CheckForm()
{
	// Date demande : obligatoire + format date
	if (CheckDate(frm.date_demande, 'Date de demande', true) == false) { return false; }
	
	// Choix obligatoire d'un poste si bouton radio poste sélectionné
	if (frm.type_materiel_1.checked == true && frm.id_poste_fk.value == "")
	{
		alert("Merci de choisir un poste");
		return false;
	}
	
	// Choix obligatoire d'une imprimante si bouton radio imprimante sélectionné
	if (frm.type_materiel_2.checked == true && frm.id_imprimante_fk.value == "")
	{
		alert("Merci de choisir une imprimante");
		return false;
	}
	
	// Choix obligatoire d'un élément réseau si bouton radio élément réseau sélectionné
	if (frm.type_materiel_3.checked == true && frm.id_element_reseau_fk.value == "")
	{
		alert("Merci de choisir un élément réseau");
		return false;
	}
}

function heure(h)		// Vérifie le champ Heures
{
	if (isNaN(h)) {alert("Le champ \"Heures\" du temps passé n'est pas valide.\nFormat HH ou H (Numérique)");}
	else {add_time();}
}

function minute(m)		// Vérifie le champ Minutes
{
	if (isNaN(m) || m > 59) {alert("Le champ \"Minutes\" du temps passé n'est pas valide.\nFormat MM ou M (Numérique et <= 59)");}
	else {add_time();}
}

function add_time()		// Fait la somme des temps d'intervention
{
	tps = 0, h = 0, m = 0;
<? for ($j=0; $j<$nb_intervenant ; $j++){ ?>
	m = m + parseInt(frm2.M_site_<?=$tbl_id_intervenant[$j];?>.value) + parseInt(frm2.M_bureau_<?=$tbl_id_intervenant[$j];?>.value);
	h = h + parseInt(frm2.H_site_<?=$tbl_id_intervenant[$j];?>.value) + parseInt(frm2.H_bureau_<?=$tbl_id_intervenant[$j];?>.value);	
<?}?>
	tps = tps + ( h * 60 ) + m;
	m = tps % 60;
	h = (tps - m)/60;
	document.frm2.temps_H.value = h;
	document.frm2.temps_M.value = m;
}

function CheckForm2()
{
	// Date réalisation : obligatoire + format date
	if (CheckDate(frm2.date_realisation, 'Date de réalisation', true) == false) { return false; }
}

function verif_heures() {
<?php
if ($id_tache) {
	if (!$temps_H && !$temps_M) {
?>
	return confirm ("Le temps passé n'a pas été enregistré.\n\nImprimer quand-même la fiche ?");
<?php
	}
}
?>
}
//-->
</SCRIPT>
<?
			WriteBoxData2Begin("TR_TachesNULL", "&nbsp;Liste des demandes d'intervention", "", "", "", "");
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
//$query = "SELECT * FROM ".$TblTache.$SQL_WhereClient." AND date_realisation IS NULL ORDER BY id_tache DESC";
$query = "SELECT * FROM ".$TblTache.$SQL_WhereClient." AND (id_etat_fk NOT IN (".id_etat_termine.",".id_etat_abandon.",".id_annule_interne.") OR id_etat_fk Is NULL) ORDER BY id_tache DESC";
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
	$Etat = "";// Remise à vide la variable $Etat;
	if (!is_null($data["id_etat_fk"]))
	{
		$Etat  = GetUnicData($TblListe, "id_liste = ".$data["id_etat_fk"], "libelle");
	}
	if ($Log_ClientComplexe == 1)	// on est en mode Admin/User chez le client
	{
		if (is_null($data["validation_adm_client"]) || $data["validation_adm_client"] == 0) { $ImgColor = "&nbsp;"; }
		else { $ImgColor = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Demande validée\">"; }
	}
	
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_tache'] == $data["id_tache"]){$Class = "TDDataListOver";}
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:hand;" onclick="self.location.href='<?=$ShortFileName;?>?id_tache=<?= $data["id_tache"]; ?>'">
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
					<!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_tache=<?= $data["id_tache"]; ?>'"></td> -->
				</tr>
<?
}
?>
			</table>
<?
			WriteBoxData2End();
			echo "<br>";
			WriteBoxData2Begin("TR_TachesNOTNULL", "&nbsp;Liste des interventions réalisées", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="01" id="TR_TachesNOTNULL">
				<tr class="TDDataListTitre">
					<td nowrap>N°</td>
					<td nowrap>Demande</td>
					<td nowrap>Matériel</td>
					<!-- <td nowrap>Description</td> -->
					<td nowrap>Titre</td>
					<td nowrap>Réalisation</td>
					<td nowrap>Temps</td>
					<td nowrap>État</td>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
//$query = "SELECT * FROM ".$TblTache.$SQL_WhereClient." AND date_realisation IS NOT NULL ORDER BY id_tache DESC";
$query = "SELECT * FROM ".$TblTache.$SQL_WhereClient." AND id_etat_fk IN (".id_etat_termine.",".id_etat_abandon.",".id_annule_interne.") ORDER BY id_tache DESC";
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
	
	$Intervenant = "&nbsp;";
	if (!is_null($data["id_intervenant_fk"]))
	{
		$Intervenant  = GetUnicData($TblIntervenant, "id_intervenant = ".$data["id_intervenant_fk"], "nom");
		$Intervenant .= " ".GetUnicData($TblIntervenant, "id_intervenant = ".$data["id_intervenant_fk"], "prenom");
	}
	$Etat = "";// Remise à vide la variable $Etat;
	if (!is_null($data["id_etat_fk"]))
	{
		$Etat  = GetUnicData($TblListe, "id_liste = ".$data["id_etat_fk"], "libelle");
	}
	//$Class = "TDDataListTacheTerminee";
	$Class = "TDDataListTacheTerminee_list";
	if ($_GET['id_tache'] == $data["id_tache"]){$Class = "TDDataListOver";}
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:hand;" onclick="self.location.href='<?=$ShortFileName;?>?id_tache=<?= $data["id_tache"]; ?>'">
					<td nowrap><?= $data["num_tache_client"]; ?></td>
					<td nowrap><?= dateUStoFR($data["date_demande"]); ?></td>
					<td nowrap><?= $Materiel; ?></td>
					<!-- <td><?//= $data["description_tache"]; ?></td> -->
					<td><?= $data["titre"]; ?></td>
					<td nowrap><?= dateUStoFR($data["date_realisation"]); ?></td>
					<td><?= $data["temps"]; ?></td>
					<td><?= $Etat; ?></td>
					<!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_tache=<?= $data["id_tache"]; ?>'"></td> -->
				</tr>
<?
}
?>
			</table>
<?
			WriteBoxData2End();
?>

		</td>
	</tr>
</table>
<br>
<? include "inc/bas.php"; ?>
