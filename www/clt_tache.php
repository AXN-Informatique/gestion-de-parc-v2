<?php

// ------------------- Mode debug -- sur suppresion d'un intervenant
define("DEBUG",false);
// ------------------- Mode debug -- sur suppresion d'un intervenant

$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

// Force connexion client si connexion ADM
if( 'ADM' == $LogProfil && 0 == $_SESSION['Log_id_client'] && ( isset( $_GET['id_demande_tache'] ) && !empty( $_GET['id_demande_tache'] ) ) ){
	$id_client_recherche = GetUnicData($TblDemandeInter, "id_demande_tache = ".$_GET['id_demande_tache'], "id_client_fk");	// id du client

	$chemin = "/index.php?connect_client=".$id_client_recherche."&id_demande_tache=".$_GET['id_demande_tache'];
	redirect($chemin);
	exit;
}
// /Vérif connexion client si connexion ADM
include_once('inc/fonctions_calcul_synthese.php');
?>
<script language="JavaScript">
var old_valeur = '';
function sauvegarde_valeur(valeur,element){
	old_valeur	= valeur;
	//document.getElementById(element).value='';
}

function load_valeur(valeur,element){
	if(document.getElementById(element).value==''){
        console.log(old_valeur);
		document.getElementById(element).value	=	old_valeur;
		add_time();
	}
	old_value = '';
}
</script>
<?


// On met la recherche en mémoire (en session)
if ($_POST["recherche"] != "")
{
    if ($_POST['mots'] != "") {
        $_SESSION['mots-recherche'] = $_POST['mots'];
        $_SESSION['titre-recherche'] = ($_POST['titre'] == 1) ? 1 : 0;
        $_SESSION['description-recherche'] = ($_POST['description'] == 1) ? 1 : 0;
        $_SESSION['compte-rendu-recherche'] = ($_POST['compte-rendu'] == 1) ? 1 : 0;
    }
    else {
        unset($_SESSION['mots-recherche']);
        unset($_SESSION['titre-recherche']);
        unset($_SESSION['description-recherche']);
        unset($_SESSION['compte-rendu-recherche']);
    }
}

// On annule la recherche et on redirige
if (isset($_GET['annuler_recherche']) && $_GET['annuler_recherche'] == 1)
{
    unset($_SESSION['mots-recherche']);
    unset($_SESSION['titre-recherche']);
    unset($_SESSION['description-recherche']);
    unset($_SESSION['compte-rendu-recherche']);

    redirect(str_replace(array('?annuler_recherche=1', '&annuler_recherche=1'), array('', ''), $_SERVER['REQUEST_URI']));
}

WriteTitrePage("Liste des demandes d'intervention", "img_titre_tache.gif");

$id_demande_tache 		= $_GET["id_demande_tache"];
$id_intervention		= $_GET["id_intervention"];
$new_intervention		= $_GET["new_intervention"];
$id_poste_fk 			= $_GET["id_poste"];
$id_imprimante_fk 		= $_GET["id_imprimante"];
$id_element_reseau_fk 	= $_GET["id_element_reseau"];
$id_element_telecom_fk 	= $_GET["id_element_telecom"];

// suppression fichier
if ($_GET["mode"] == "supprimer_fichier") {
    $id_demande_intervention = ($_GET["id_demande_intervention"]) ? $_GET["id_demande_intervention"] : "";
    $id_intervention = ($_GET["id_intervention"]) ? $_GET["id_intervention"] : "";

    if ($_GET["fichier_attache_a"] == 'demande'){
        $repertoire_fichier = PATH_DEMANDE_FICHIER;
        $table_file_bdd = $TblDemandeInter_file;
    }elseif ($_GET["fichier_attache_a"] == 'intervention'){
        $repertoire_fichier = PATH_INTERVENTION_FICHIER;
        $table_file_bdd = $TblIntervention_file;
    }else{
        die("Paramètres manquants");
    }
	$sql 	= "SELECT * FROM ".$table_file_bdd." WHERE id_fichier = ".$_GET["id_fichier"];
	$result	= mysql_query($sql);
	if (mysql_num_rows($result) > 0) {
		$path_parts = pathinfo(mysql_result($result, 0, "nom_fichier"));
		$extension	= $path_parts["extension"];
		if (unlink($repertoire_fichier.mysql_result($result, 0, "id_fichier").".".$extension) === false) die("<br>suppression de <b>".$repertoire_fichier.mysql_result($result, 0, "id_fichier").".".$extension."</b> impossible");
		mysql_query("DELETE FROM ".$table_file_bdd." WHERE id_fichier = ".$_GET["id_fichier"]);
	}
	$RedirectFile = $ShortFileName."?id_demande_tache=".$id_demande_intervention;
    if ($_GET["id_intervention"]) $RedirectFile .= "&id_intervention=".$id_intervention;
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "<?=$RedirectFile;?>";
//-->
</SCRIPT>
<?
}
// suppression fichier

// -- validation du formulaire de demande d'intervention --------------------------------------
if ($_POST["submit"] != "") {

	switch ($_POST["type_materiel"]) {
		case 0 :
			$id_poste_fk 			= "NULL";
			$id_imprimante_fk 		= "NULL";
			$id_element_reseau_fk	= "NULL";
			$id_element_telecom_fk	= "NULL";
			$Materiel				= "Parc général";
			break;
		case 1 :
			$id_poste_fk 			= $_POST["id_poste_fk"];
			$id_imprimante_fk 		= "NULL";
			$id_element_reseau_fk	= "NULL";
			$id_element_telecom_fk	= "NULL";
			$Materiel				= "Poste - ".GetUnicData($TblPoste, "id_poste = ".$id_poste_fk, "nom_poste");
			break;
		case 2 :
			$id_poste_fk 			= "NULL";
			$id_imprimante_fk 		= $_POST["id_imprimante_fk"];
			$id_element_reseau_fk	= "NULL";
			$id_element_telecom_fk	= "NULL";
			$Materiel				= "Imprimante - ".GetUnicData($TblCLTImprim, "id_imprimante = ".$id_imprimante_fk, "nom_imprimante");
			break;
		case 3 :
			$id_poste_fk 			= "NULL";
			$id_imprimante_fk 		= "NULL";
            $id_element_reseau_fk	= $_POST["id_element_reseau_fk"];
            $id_element_telecom_fk  = "NULL";
            $Materiel				= "Imprimante - ".GetUnicData($TblElementReseau, "id_element_reseau = ".$id_element_reseau_fk, "libelle_element");
			break;
		case 4 :
			$id_poste_fk 			= "NULL";
			$id_imprimante_fk 		= "NULL";
            $id_element_telecom_fk	= $_POST["id_element_telecom_fk"];
            $id_element_reseau_fk   = "NULL";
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
	if ($_POST["id_etat_fk"] 		== "") { $id_etat_fk 		= "NULL"; } else { $id_etat_fk 			= $_POST["id_etat_fk"]; 						}
	//echo "<pre>".print_r($_POST)."</pre>";die();

	// gestion de la validation
	if ($Log_ClientComplexe == 1) {	// on est en mode Admin/User chez le client
		if ($Log_ClientADM == 0 && $LogProfil != "ADM") { // le connecté n'est pas client-administrateur ni AXN
			$validation_adm_client = 0;
		} else {
			$validation_adm_client = $_POST["validation_adm_client"];
		}
	} else { // mode simple, la validation est implicite
		$validation_adm_client = 1;
	}

	// mise à jour --------------------------------------------------------------------------
	if ( $id_demande_tache != "") {
		// récupération de l'information : la demande avait-elle été déjà validée ou non ?
		$validation_adm_client_BDD = GetUnicData($TblDemandeInter, "id_demande_tache = ".$id_demande_tache, "validation_adm_client");
		// si client est complexe et que la modification est réalisée par un utilisateur (non admin client et non AXN), alors la demande repasse à 'non validée'
		if ($Log_ClientComplexe == 1 && $Log_ClientADM == 0 && $LogProfil != "ADM") {$validation_adm_client = 0; }
		$query = 	"UPDATE ".$TblDemandeInter." SET
					id_poste_fk					= ".$id_poste_fk.",
					id_imprimante_fk			= ".$id_imprimante_fk.",
					id_element_reseau_fk		= ".$id_element_reseau_fk.",
					id_element_telecom_fk		= ".$id_element_telecom_fk.",
					date_demande				= ".$date_demande.",
					demandeur					= '".$_POST["demandeur"]."',
					id_service_fk				= ".$id_service_fk.",
					lieu_intervention			= '".$_POST["lieu_intervention"]."',
					site_geographique			= '".$_POST["site_geographique"]."',
					num_affaire					= '".$_POST["num_affaire"]."',
					probleme					= '".$_POST["probleme"]."',
					description_tache			= '".$_POST["description_tache"]."',
					demandeur_axn				= '".$_POST["demandeur_axn"]."',
					titre						= '".$_POST["titre"]."'";
				if ($LogProfil == 'ADM'){ // seul AXN modifie l'état. Celui-ci est conservé si client modifie la fiche
					$query .= ",
					id_etat_fk					= ".$id_etat_fk;
				}
				if ($LogProfil != 'ADM'){ // l'état de validation n'est pas modifié par l'intervention de AXN sur la fiche
					$query .= ",
					validation_adm_client		= ".$validation_adm_client;
				}
				$query .= "
					WHERE id_demande_tache		= ".$id_demande_tache;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
		// envoi du mail ----------

		// 1 seule possibilité pour l'envoi de mail :
		//		1. le client est en mode complexe (Admin client + user client) 	: mail envoyée à AXN
		//			(si la demande n'était pas validée et qu'elle est validée maintenant)
		if ($validation_adm_client == 1 && $_POST["chk_envoi_mail"] == 1) {
				if (getrecordcount($TblListe,"id_liste=".$id_etat_fk) != 0) $etat = getunicdata($TblListe,"id_liste=".$id_etat_fk,"libelle");
				$email_suppl  = getunicdata("t01_client", "id_client = ".$Log_id_client, "email_suppl");
				$email_suppl  = ($email_suppl != "") ? ";".$email_suppl : "" ;
				SendMailTache2("AXN", $CST_EmailAXN.$email_suppl, $TblClient, $TblDemandeInter, $Log_id_client, $id_demande_tache, $Materiel, $_POST["date_demande"], $_POST["demandeur"], $_POST["demandeur_axn"], $_POST["titre"], $_POST["site_geographique"], $_POST["lieu_intervention"], $Service, $_POST["probleme"], $_POST["description_tache"],$etat);
			//}
		}
		// /envoi du mail ----------
		if ($validation_adm_client == 2)
		{
			$query =	"UPDATE ".$TblDemandeInter." SET id_etat_fk = ".id_annule_interne." WHERE id_demande_tache = ".$id_demande_tache." AND isnull(id_etat_fk)";
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
		else
		{
		    /**
		     * TODO voir pb "annulé interne"
		     */
		    // l'état est remis à NULL lorsque l'on est "AXN" et qu'on choisi l'état "annulé interne", AXN ne peut donc pas choisir l'état "annulé interne"
		    // il est aussi remis à null lorsque le client est administrateur et qu'il choisi
		    // ---- soit "Demande validée par l'administrateur" peut-être créer un état "validé interne" ?
		    // ---- soit "Demande non lue par l'administrateur"
			/* l'état de l'intervention est conservée malgré la modification et la validation */
			$query =	"UPDATE ".$TblDemandeInter." SET id_etat_fk = NULL WHERE id_demande_tache = ".$id_demande_tache." AND id_etat_fk = ".id_annule_interne;
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
			//echo $query; die();
		}

	}
	// /mise à jour -------------------------------------------------------------------------

	// ajout --------------------------------------------------------------------------------
	else {
		// récupération du dernier num_tache_client pour incrémentation
		//		si le client a au moins 1 tache en BDD, on incrémente, sinon on commence à 1
		if (GetRecordCount($TblDemandeInter, " id_client_fk = ".$Log_id_client) > 0) {
			$num_tache_client = GetUnicData($TblDemandeInter, " id_client_fk = ".$Log_id_client, "MAX(num_tache_client)") + 1;
		} else {
			$num_tache_client = 1;
		}

		$query = 	"INSERT INTO ".$TblDemandeInter." (
					id_client_fk,
					num_tache_client,
					id_poste_fk,
					id_imprimante_fk,
					id_element_reseau_fk,
					id_element_telecom_fk,
					date_demande,
					demandeur,
					id_service_fk,
					num_affaire,
					lieu_intervention,
					site_geographique,
					probleme,
					description_tache,
					validation_adm_client,
					demandeur_axn,
					id_etat_fk,
					titre)
					VALUES(
					".$Log_id_client.",
					".$num_tache_client.",
					".$id_poste_fk.",
					".$id_imprimante_fk.",
					".$id_element_reseau_fk.",
					".$id_element_telecom_fk.",
					".$date_demande.",
					'".$_POST["demandeur"]."',
					".$id_service_fk.",
					'".$_POST["num_affaire"]."',
					'".$_POST["lieu_intervention"]."',
					'".$_POST["site_geographique"]."',
					'".$_POST["probleme"]."',
					'".$_POST["description_tache"]."',
					".$validation_adm_client.",
					'".$_POST["demandeur_axn"]."',
					".$id_etat_fk.",
					'".$_POST["titre"]."')";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_demande_tache = mysql_insert_id();

		if ($_SERVER['QUERY_STRING'] != "") $QueryString = "&";
		$RedirectFile = $FileName.$QueryString."id_demande_tache=".$id_demande_tache;

		// envoi du mail ----------

		// 2 possibilités :
		//		1. le client est en mode complexe (Admin client + user client) 	: mail envoyée à l'Admin client pour validation
		//		2. le client est en mode simple (user client uniquement) 		: mail envoyée à AXN
		$email_suppl  = getunicdata("t01_client", "id_client = ".$Log_id_client, "email_suppl");
		$email_suppl  = ($email_suppl != "") ? ";".$email_suppl : "" ;
		if ($validation_adm_client == 1) { $MailTo = $CST_EmailAXN.$email_suppl; $Format =  "AXN"; }
		else {
			$MailTo = GetUnicData($TblClient, " id_client = ".$Log_id_client, "mail_adm_client");
			if (is_null($MailTo) || $MailTo == "") { $MailTo = $CST_EmailAXN.$email_suppl; $Format =  "AXN"; } else { $Format =  ""; }
		}

		if ($_POST["id_service_fk"] != "") {
			$Service = GetUnicData($TblService, "id_service = ".$id_service_fk, "nom_service");
		}

		if ($_POST["chk_envoi_mail"] == "1") {		// la case à cocher "Envoyer l'intervention par mail" est cochée
			if (getrecordcount($TblListe,"id_liste=".$id_etat_fk) != 0) $etat = getunicdata($TblListe,"id_liste=".$id_etat_fk,"libelle");
			SendMailTache2($Format, $MailTo, $TblClient, $TblDemandeInter, $Log_id_client, $id_demande_tache, $Materiel, $_POST["date_demande"], $_POST["demandeur"], $_POST["demandeur_axn"], $_POST["titre"], $_POST["site_geographique"], $_POST["lieu_intervention"], $Service, $_POST["probleme"], $_POST["description_tache"],$etat);
		}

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
    if ($id_intervention != "") {
         $ancien_id_cm = getunicdata($TblIntervention,'id_intervention='.$id_intervention,'id_cm_fk'); // Vérifie si on a changé l'intervention de contrat
    }

	if ($_POST["id_intervenant_fk"] 	== "") { $id_intervenant_fk 	= "NULL"; } else { $id_intervenant_fk 		= $_POST["id_intervenant_fk"]; 						}
	if ($_POST["date_realisation"] 		== "") { $date_realisation 		= "NULL"; } else { $date_realisation 		= "'".dateFRtoUS($_POST["date_realisation"])."'";	}
	if ($_POST["id_etat_fk"] 			== "") { $id_etat_fk 			= "NULL"; } else { $id_etat_fk 				= $_POST["id_etat_fk"]; 							}
	if ($_POST["id_client_logiciel_fk"] == "") { $id_client_logiciel_fk = "NULL"; } else { $id_client_logiciel_fk 	= $_POST["id_client_logiciel_fk"]; 					}
    if ($_POST["id_objet_compte_rendu_fk"] == "") { $id_objet_compte_rendu_fk = "NULL"; } else { $id_objet_compte_rendu_fk 	= $_POST["id_objet_compte_rendu_fk"]; 		}
	if ($_POST["temps_H"] == "" && $_POST["temps_M"] == "") { $temps_intervention 	= "NULL";

	} else {
		$heure 	= (empty($_POST["temps_H"])) ? "00" : $_POST["temps_H"];
		$minute = (empty($_POST["temps_M"])) ? "00" : $_POST["temps_M"];
		$temps_intervention 	= "'".$heure.":".$minute."'";
	}
	if ($_POST["trajet_H"] == "" && $_POST["trajet_M"] == "") { $temps_trajet 	= "NULL";
	} else {
		$heure 	= (empty($_POST["trajet_H"])) ? "00" : $_POST["trajet_H"];
		$minute = (empty($_POST["trajet_M"])) ? "00" : $_POST["trajet_M"];
		$temps_trajet 	= "'".$heure.":".$minute."'";
	}

	if ($_POST["sujet_install"] 		== "") { $sujet_install 		= "0"; 	  } else { $sujet_install 		= "1"; }
	if ($_POST["sujet_maintenance"] 	== "") { $sujet_maintenance 	= "0"; 	  } else { $sujet_maintenance 	= "1"; }
	if ($_POST["sujet_formation"] 		== "") { $sujet_formation 		= "0"; 	  } else { $sujet_formation 	= "1"; }
	if ($_POST["commentaire_axn"] 		== "") { $commentaire_axn 		= ""; 	  } else { $commentaire_axn 	= $_POST["commentaire_axn"]; }
    if ($_POST["id_site_fk"] == "" || $_POST["id_site_fk"] == "0") {
        $id_site_fk = "NULL";
    } else {
        $id_site_fk = $_POST["id_site_fk"];
    }
	if ($_POST["id_cm_fk"] == "" || $_POST["id_cm_fk"] == "0") {
		$id_cm_fk = "NULL"; 
		$hors_decompte_cm = '1';
	} else { 
		$id_cm_fk = $_POST["id_cm_fk"];
		$hors_decompte_cm = '0';
	}


	// mise à jour
	if ($id_intervention != "") {
		// Verification de la date de l'intervention se situe bien dans les dates du CM
		verif_date_cm($id_cm_fk,$date_realisation);
		// Verification de la date de l'intervention se situe bien dans les dates du CM
		$query = 	"UPDATE ".$TblIntervention." SET
					id_demande_tache_fk 	=  ".$id_demande_tache.",
					date_realisation 		=  ".$date_realisation.",
					sujet 					= '".$_POST["sujet"]."',
					id_client_logiciel_fk 	=  ".$id_client_logiciel_fk.",
					sujet_install 			=  ".$sujet_install.",
					sujet_maintenance 		=  ".$sujet_maintenance.",
					sujet_formation 		=  ".$sujet_formation.",
					id_objet_compte_rendu_fk=  ".$id_objet_compte_rendu_fk.",
					compte_rendu 			= '".$_POST["compte_rendu"]."',
					temps_intervention 		=  ".$temps_intervention.",
					temps_trajet 			=  ".$temps_trajet.",
					pieces_vente 			= '".$_POST["pieces_vente"]."',
					commentaire_axn 		= '".$commentaire_axn."',
					id_site_fk 				=  ".$id_site_fk." ,
					id_cm_fk				=  ".$id_cm_fk." ,
					hors_decompte_cm		= '".$hors_decompte_cm."' 
					WHERE id_intervention 	=  ".$id_intervention;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// / mise à jour

	// ajout
		else {
		if (GetRecordCount($TblIntervention, " id_demande_tache_fk = ".$id_demande_tache) > 0) {
			$num_intervention_demande = GetUnicData($TblIntervention, " id_demande_tache_fk = ".$id_demande_tache, "MAX(num_intervention_demande)") + 1;
		} else {
			$num_intervention_demande = 1;
		}
		// Verification de la date de l'intervention se situe bien dans les dates du CM
		verif_date_cm($id_cm_fk, $date_realisation);
		// Verification de la date de l'intervention se situe bien dans les dates du CM
		$query = 	"INSERT INTO ".$TblIntervention." (
					id_demande_tache_fk,
					num_intervention_demande,
					date_realisation,
					sujet,
					id_client_logiciel_fk,
					sujet_install,
					sujet_maintenance,
					sujet_formation,
					compte_rendu,
					temps_intervention,
					temps_trajet,
					pieces_vente,
					commentaire_axn,
					id_site_fk,
					id_cm_fk,
					hors_decompte_cm
				)
				VALUES (
					".$id_demande_tache.",
					".$num_intervention_demande.",
					".$date_realisation.",
					'".$_POST["sujet"]."',
					".$id_client_logiciel_fk.",
					".$sujet_install.",
					".$sujet_maintenance.",
					".$sujet_formation.",
					'".$_POST["compte_rendu"]."',
					".$temps_intervention.",
					".$temps_trajet.",
					'".$_POST["pieces_vente"]."',
					'".$commentaire_axn."',
					".$id_site_fk.",
					".$id_cm_fk." ,
					".$hors_decompte_cm."
					)";

		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_intervention = mysql_insert_id();

		$RedirectFile = $ShortFileName."?id_demande_tache=".$id_demande_tache."&id_intervention=".$id_intervention;
		}
	// / ajout

	// mise à jour des intervenants (qui sont maintenant dans une table séparée => plusieurs intervenants par intervention)
	$query = "SELECT * FROM ".$TblIntervenant." ORDER BY nom, prenom";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if ($_POST["del_".$data["id_intervenant"]] == "supprimer")											// intervenant non reçu => suppression
		{
			//suppression de l'intervenant
			$query = "DELETE FROM ".$TblInterTache." WHERE id_intervenant_fk = ".$data["id_intervenant"]." AND id_intervention_fk = ".$id_intervention;
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

			// Mise à jour du temps total de l'intervention
			$query = "SELECT * FROM ".$TblInterTache." WHERE id_intervention_fk = ".$id_intervention;
			if (DEBUG) echo $query."<br>";
			$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
			$Minute_total = 0;
			$Heure_total = 0;
			while ($data = mysql_fetch_array($result))
			{
				$temps_H = substr($data["temps_intervention_bureau"], 0, 2);
				$temps_M = substr($data["temps_intervention_bureau"], 3, 2);

				$temps_H_site = substr($data["temps_intervention_site"], 0, 2);
				$temps_M_site = substr($data["temps_intervention_site"], 3, 2);

				$Heure_total = $Heure_total + $temps_H + $temps_H_site;
				$Minute_total = $Minute_total + $temps_M + $temps_M_site;
				if (DEBUG) echo $temps_H.":".$temps_M." :: ".$temps_H_site.":".$temps_M_site." -- ".$Heure_total.":".$Minute_total."<br>";
			}
			// Ajout du temps du trajet
			$temps_trajet = GetUnicData($TblIntervention,"id_intervention = ".$id_intervention,"temps_trajet");
			if (DEBUG) echo $temps_trajet."<br><br>";

			$temps_H_trajet = substr($temps_trajet, 0, 2);
			$temps_M_trajet = substr($temps_trajet, 3, 2);

			$Heure_total = $Heure_total + $temps_H_trajet;
			$Minute_total = $Minute_total + $temps_M_trajet;
			// Ajout du temps du trajet

			$Temps_total = ($Heure_total * 60) + $Minute_total;
			$Minute_total = $Temps_total % 60;

			$Heure_total = ($Temps_total - $Minute_total) / 60;
			$Temps_total = "'".$Heure_total.":".$Minute_total."'";
			if (DEBUG) echo ":".$Temps_total."<br><br>";
			$query = "UPDATE ".$TblIntervention." SET temps_intervention =".$Temps_total." WHERE id_intervention = ".$id_intervention;
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
			if (DEBUG) echo $query;
			if (DEBUG) echo die();
		}
		else
		{
			$heure					= (empty($_POST["H_site_".$data["id_intervenant"]])) ? "00" : $_POST["H_site_".$data["id_intervenant"]];
			$minute					= (empty($_POST["M_site_".$data["id_intervenant"]])) ? "00" : $_POST["M_site_".$data["id_intervenant"]];
			$temps_inter_site		= "'".$heure.":".$minute."'";
			$heure					= (empty($_POST["H_bureau_".$data["id_intervenant"]])) ? "00" : $_POST["H_bureau_".$data["id_intervenant"]];
			$minute					= (empty($_POST["M_bureau_".$data["id_intervenant"]])) ? "00" : $_POST["M_bureau_".$data["id_intervenant"]];
			$temps_inter_bureau		= "'".$heure.":".$minute."'";

			$query = 	"UPDATE ".$TblInterTache." SET temps_intervention_site =".$temps_inter_site.", temps_intervention_bureau =".$temps_inter_bureau."
						WHERE id_intervenant_fk = ".$data["id_intervenant"]." AND id_intervention_fk = ".$id_intervention;
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
	}
	if ($_POST["new_intervenant"] != "")		// nouveau intervenant reçu
	{
	// s'il n'existe pas déjà, on l'ajoute
		if (GetRecordCount($TblInterTache, "id_intervenant_fk = ".$_POST["new_intervenant"]." AND id_intervention_fk = ".$id_intervention) == 0)
		{
			$query = "INSERT INTO ".$TblInterTache." (id_intervenant_fk, id_intervention_fk)
					 VALUES(".$_POST["new_intervenant"].", ".$id_intervention.")";
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
	}
	// Mise à jour du temps total de la demande
	$query = "SELECT * FROM ".$TblIntervention." WHERE id_demande_tache_fk = ".$id_demande_tache;
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$Minute_total = 0;
	$Heure_total = 0;
	$operateur = "";
	while ($data = mysql_fetch_array($result)){
		if ($temps_H = substr($data["temps_intervention"], 0, 1) == "-"){
			$temps_H = substr($data["temps_intervention"], 1, 2);
			$temps_M = substr($data["temps_intervention"], 4, 2);
			$operateur = "-";
		}else{
			$temps_H = substr($data["temps_intervention"], 0, 2);
			$temps_M = substr($data["temps_intervention"], 3, 2);
			$operateur = "+";
		}


		if ($operateur == "-"){
			$Minute_total = $Minute_total - $temps_M;
			$Heure_total  = $Heure_total - $temps_H;
		}elseif($operateur == "+"){
			$Minute_total = $Minute_total + $temps_M;
			$Heure_total = $Heure_total + $temps_H;
		}
	}
	$Temps_total = ($Heure_total * 60) + $Minute_total;
	$Minute_total = $Temps_total % 60;
	$Heure_total = ($Temps_total - $Minute_total) / 60;
	if (substr($Heure_total,0,1) == "-" || substr($Minute_total,0,1) == "-"){
		$Temps_total = "'-".str_replace("-","",$Heure_total).":".str_replace("-","",$Minute_total)."'";
	}else{
		$Temps_total = "'".$Heure_total.":".$Minute_total."'";
	}
	$query = "UPDATE ".$TblDemandeInter." SET temps_total =".$Temps_total." WHERE id_demande_tache=".$id_demande_tache;
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

	// On a changé l'intervention de contrat, on met à jour les 2 contrats
	if ($ancien_id_cm != $id_cm_fk)
	{
		if (!is_null($ancien_cm)){
		  	$query_cm = "SELECT * FROM ".$TblCM." WHERE id_cm = ".$ancien_id_cm;
	    	$result_cm = mysql_query($query_cm);
	    	if (mysql_num_rows($result_cm) > 0){
	    	    $data = mysql_fetch_array($result_cm);
	    	    $DateDebut	       			= $data["date_debut"];
	    	    $Duree    	       			= $data["duree"];
	    	    $DateFin	       			= $data["date_fin"];
	    	    $quantite_cm				= $data["quantite"];
	    	    $quantite_H 				= strtok($quantite_cm,":");
	    	    $quantite_M 				= strtok(":");
	    	    $plafonner                  = $data["plafonner"];
	    	    $plafond                    = $data["plafond"];
	    	    $plafond_H                  = strtok($data["plafond"],":");
	    	    $plafond_M	                = strtok(":");
	    	    $solde_initial              = $data["solde_initial"];
	    	    $solde_initial_H            = strtok($data["solde_initial"],":");
	    	    $solde_initial_M	        = strtok(":");
	    	}
			calcul_synthese_contrat($ancien_id_cm, $DateDebut, $Duree, $DateFin, array($solde_initial_H, $solde_initial_M), array($quantite_H, $quantite_M), $plafonner, array($plafond_H, $plafond_M));
		}
	}

	if (!is_null($id_cm_fk))
	{
		$query_cm = "SELECT * FROM ".$TblCM." WHERE id_cm = ".$id_cm_fk;
		$result_cm = mysql_query($query_cm);
		if (mysql_num_rows($result_cm) > 0){
		    $data = mysql_fetch_array($result_cm);
		    $DateDebut	       			= $data["date_debut"];
		    $Duree    	       			= $data["duree"];
		    $DateFin	       			= $data["date_fin"];
		    $quantite_cm				= $data["quantite"];
		    $quantite_H 				= strtok($quantite_cm,":");
		    $quantite_M 				= strtok(":");
		    $plafonner                  = $data["plafonner"];
		    $plafond                    = $data["plafond"];
		    $plafond_H                  = strtok($data["plafond"],":");
		    $plafond_M	                = strtok(":");
		    $solde_initial              = $data["solde_initial"];
		    $solde_initial_H            = strtok($data["solde_initial"],":");
		    $solde_initial_M	        = strtok(":");
		}
		calcul_synthese_contrat($id_cm_fk, $DateDebut, $Duree, $DateFin, array($solde_initial_H, $solde_initial_M), array($quantite_H, $quantite_M), $plafonner, array($plafond_H, $plafond_M));
	}
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "<?=$RedirectFile;?>";
//-->
</SCRIPT>
<?
}
// -- /validation du formulaire de compte-rendu -----------------------------------------------
if ( $id_demande_tache != "")
{
	$query = "SELECT * FROM ".$TblDemandeInter." WHERE id_demande_tache = ".$id_demande_tache;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_demande_tache 		= $data["id_demande_tache"];
		$titre					= $data["titre"];
		$num_tache_client		= $data["num_tache_client"];
		$id_poste_fk 			= $data["id_poste_fk"];
		$id_imprimante_fk 		= $data["id_imprimante_fk"];
		$id_element_reseau_fk 	= $data["id_element_reseau_fk"];
		$id_element_telecom_fk 	= $data["id_element_telecom_fk"];
		$date_demande 			= dateUStoFR($data["date_demande"]);
		$demandeur 				= $data["demandeur"];
		$id_service_fk 			= $data["id_service_fk"];
		$num_affaire			= $data["num_affaire"];
		$lieu_intervention		= $data["lieu_intervention"];
		$site_geographique		= $data["site_geographique"];
		$probleme    			= $data["probleme"];
		$description_tache		= $data["description_tache"];
		$validation_adm_client	= $data["validation_adm_client"];
		$demandeur_axn			= $data["demandeur_axn"];
		$temps_H				= substr($data["temps_total"], 0, 2);
		$temps_M				= substr($data["temps_total"], 3, 2);
		$id_etat_fk 			= $data["id_etat_fk"];
		$id_cm_fk				= $data["id_cm_fk"];
		$hors_decompte_cm		= $data["hors_decompte_cm"];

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
	if ($id_element_telecom_fk 	!= "") { $SousTitreRub .= " pour l'élément télécom : ".GetUnicData($TblElementsTelecom, "id_element_telecom = ".$id_element_telecom_fk, "libelle_element")." - <a href=\"clt_element_telecom.php?id_element_telecom=".$id_element_telecom_fk."\">Retour élément télécom</a>"; }
}
$FormSeparator = "<tr><td colspan=\"10\" style=\"border-top:solid 1px #E0AD37;\"><img src=\"img/_.gif\"></td></tr>";
?>
<table width="95%" align="center" border="0" cellspacing="0"
    cellpadding="0">
    <tr>
<?
		if ($id_intervention != ""){
?>
			<td align="right">
			<?php if (!empty($_SESSION["Log_login"]) && $LogProfil == "ADM") { ?>
    			<a href="clt_tache_mail.php?id_demande_tache=<?=$id_demande_tache;?>&id_intervention=<?=$id_intervention;?>">Envoyer par e-mail&nbsp;<img src="img/ico_mail.gif" alt="Envoyer par mail la fiche d'intervention" border="0" /></a>
                <br />
            <?php } ?>
            <a href="clt_tache_pdf.php?id_demande_tache=<?=$id_demande_tache;?>&id_intervention=<?=$id_intervention;?>" target="_blank">Format PDF&nbsp;<img src="img/icone_pdf.gif" alt="Imprimer la fiche d'intervention" border="0" height="15px" /></a>
			<a href="clt_tache_print_html.php?id_demande_tache=<?=$id_demande_tache;?>&id_intervention=<?=$id_intervention;?>">(HTML)</a>
		</td>
<?
		}elseif($id_demande_tache != ""){
?>
			<td align="right">
			<?php if (!empty($_SESSION["Log_login"]) && $LogProfil == "ADM") { ?>
    			<a href="clt_tache_mail.php?id_demande_tache=<?=$id_demande_tache;?>">Envoyer par e-mail&nbsp;<img src="img/ico_mail.gif" alt="Envoyer par mail la fiche d'intervention" border="0" /></a>
                <br />
            <?php } ?>

            <a href="clt_tache_pdf.php?id_demande_tache=<?=$id_demande_tache;?>" target="_blank">Format PDF&nbsp;<img src="img/icone_pdf.gif" alt="Imprimer la fiche d'intervention" border="0" height="15px" /></a>
			<a href="clt_tache_print_html.php?id_demande_tache=<?=$id_demande_tache;?>">(HTML)</a>
		</td>
<?
		}
?>
	</tr>
</table>

<table width="95%" align="center" border="0" cellspacing="0"
    cellpadding="0" _style="border:solid 1px Red;">
    <tr>
        <td>
<?
		// Formulaire de demande d'intervention
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub, "", "ico_new.gif", "Nouvelle demande d'intervention", "self.location.href='".$ShortFileName."'");
?>
			<form action="<?= $FileName ?>" method="post" name="frm"
                onsubmit="return CheckForm()">
                <table width="100%" border="0" cellspacing="02"
                    cellpadding="0" _style="border:solid 1px green;">
                    <tr>
                        <td class="TDFormTitre" valign="top">Titre de
                            l'intervention</td>
                        <td class="TDFormData">
                            <input type="text" name="titre" size="105"
                                value="<?php echo($titre);?>">
                        </td>
                    </tr>
				<?=$FormSeparator;?>
					<tr>
                        <td class="TDFormTitre" valign="top">Type de
                            matériel concerné</td>
                        <td class="TDFormData">
                            <table border="0" cellspacing="02"
                                cellpadding="0">
                                <tr>
                                    <td class="TDFormData">
                                        <input type="radio"
                                            name="type_materiel"
                                            id="type_materiel_0"
                                            value="0"
                                            onclick="ShowMaterialList();"
                                            <? if ((is_null($id_poste_fk) && is_null($id_imprimante_fk) && is_null($id_element_reseau_fk)) || $id_demande_tache == "") { ?>
                                            checked <? } ?>>
                                    </td>
                                    <td class="TDFormData">Parc en
                                        général</td>
                                    <td class="TDFormData">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td class="TDFormData">
                                        <input type="radio"
                                            name="type_materiel"
                                            id="type_materiel_1"
                                            value="1"
                                            onclick="ShowMaterialList();"
                                            <? if (!is_null($id_poste_fk) || (is_null($id_poste_fk) && $id_demande_tache == "")) { ?>
                                            checked <? } ?>>
                                    </td>
                                    <td class="TDFormData">Poste</td>
                                    <td class="TDFormData">
                                        <select name="id_poste_fk"
                                            disabled
                                            _style="visibility:hidden;">
                                            <option value="">Choisissez
                                                un poste</option>
                                            <option value="">----------------------------------------</option>
<?
$query = "SELECT id_poste, nom_poste,
  (SELECT GROUP_CONCAT(CONCAT(nom, ' ', IFNULL(prenom, '')) SEPARATOR ';')
  FROM ". $TblPosteUser ." t0302 INNER JOIN ". $TblUser ." t02 ON t02.id_utilisateur = t0302.id_utilisateur_fk
  WHERE t0302.id_poste_fk = id_poste
  )
  as utilisateurs
  FROM ".$TblPoste.$SQL_WhereClient."
  AND (poste_actif = '1' OR id_poste = '". $id_poste_fk ."')
  ORDER BY nom_poste";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_poste"] == $id_poste_fk) { $Selected = " selected"; } else { $Selected = ""; }
  $valeur_affichee = $data["nom_poste"];
  if (!is_null($data["utilisateurs"])) $valeur_affichee .= " (". $data["utilisateurs"] .")"
?>
										<option value="<?= $data["id_poste"]; ?>" <?=$Selected;?>><?= $valeur_affichee; ?></option>
<?
}
?>
									</select>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="TDFormData">
                                        <input type="radio"
                                            name="type_materiel"
                                            id="type_materiel_2"
                                            onclick="ShowMaterialList();"
                                            value="2"
                                            <? if (!is_null($id_imprimante_fk)) { ?>
                                            checked <? } ?>>
                                    </td>
                                    <td class="TDFormData">Imprimante</td>
                                    <td class="TDFormData">
                                        <select name="id_imprimante_fk"
                                            disabled
                                            _style="visibility:hidden;">
                                            <option value="">Choisissez
                                                une imprimante</option>
                                            <option value="">----------------------------------------</option>
<?
$query = "SELECT * FROM ".$TblCLTImprim.$SQL_WhereClient." ORDER BY nom_imprimante";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_imprimante"] == $id_imprimante_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
										<option value="<?= $data["id_imprimante"]; ?>" <?=$Selected;?>><?= $data["nom_imprimante"]; ?></option>
<?
}
?>
									</select>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="TDFormData">
                                        <input type="radio"
                                               name="type_materiel"
                                               id="type_materiel_4"
                                               onclick="ShowMaterialList();"
                                               value="4"
                                            <? if (!is_null($id_element_telecom_fk)) { ?>
                                                checked <? } ?>>
                                    </td>
                                    <td class="TDFormData">Télécom</td>
                                    <td class="TDFormData">
                                        <select name="id_element_telecom_fk"
                                                disabled
                                                _style="visibility:hidden;">
                                            <option value="">Choisissez
                                                un élément télécom</option>
                                            <option value="">----------------------------------------</option>
                                            <?
                                            $query = "SELECT * FROM ".$TblElementsTelecom.$SQL_WhereClient." ORDER BY libelle_element";
                                            $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
                                            while ($data = mysql_fetch_array($result))
                                            {
                                                if ($data["id_element_telecom"] == $id_element_telecom_fk) { $Selected = " selected"; } else { $Selected = ""; }
                                                ?>
                                                <option value="<?= $data["id_element_telecom"]; ?>" <?=$Selected;?>><?= $data["libelle_element"]; ?></option>
                                                <?
                                            }
                                            ?>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="TDFormData">
                                        <input type="radio"
                                            name="type_materiel"
                                            id="type_materiel_3"
                                            onclick="ShowMaterialList();"
                                            value="3"
                                            <? if (!is_null($id_element_reseau_fk)) { ?>
                                            checked <? } ?>>
                                    </td>
                                    <td class="TDFormData">Élement
                                        réseau</td>
                                    <td class="TDFormData">
                                        <select
                                            name="id_element_reseau_fk"
                                            disabled
                                            _style="visibility:hidden;">
                                            <option value="">Choisissez
                                                un élément réseau</option>
                                            <option value="">----------------------------------------</option>
<?
$query = "SELECT * FROM ".$TblElementReseau.$SQL_WhereClient." ORDER BY libelle_element";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_element_reseau"] == $id_element_reseau_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
										<option value="<?= $data["id_element_reseau"]; ?>"
                                                <?=$Selected;?>><?= $data["libelle_element"]; ?></option>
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
                            <table width="100%" border="0"
                                cellspacing="0" cellpadding="0">
                                <tr>
                                    <td>
                                        <input type="text"
                                            name="date_demande"
                                            size="10"
                                            value="<?=$date_demande;?>"
                                            <?SetDateInput();?>><?Descript("jj/mm/aaaa");?>
								</td>
                                    <td class="TDFormTitre"
                                        align="right">
                                        Site géographique&nbsp;
                                        <input type="text"
                                            name="site_geographique"
                                            size="40"
                                            value="<?=$site_geographique;?>">
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="TDFormTitre">Service</td>
                        <td colspan="2">
                            <table width="100%" border="0"
                                cellspacing="0" cellpadding="0">
                                <tr>
                                    <td>
                                        <select name="id_service_fk"
                                            _style="visibility:hidden;">
                                            <option value="">Choisissez
                                                un service</option>
                                            <option value="">----------------------------------------</option>
<?
$query = "SELECT * FROM ".$TblService.$SQL_WhereClient." ORDER BY nom_service";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_service"] == $id_service_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
										<option value="<?= $data["id_service"]; ?>" <?=$Selected;?>><?= $data["nom_service"]; ?></option>
<?
}
?>
							</select>
                                    </td>
                                    <td class="TDFormTitre"
                                        align="right">
                                        Lieu d'intervention&nbsp;
                                        <input type="text"
                                            name="lieu_intervention"
                                            size="40"
                                            value="<?=$lieu_intervention;?>">
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="TDFormTitre">Demandeur</td>
                        <td colspan="2">
                            <table width="100%" border="0"
                                cellspacing="0" cellpadding="0">
                                <tr>
                                    <td>
                                        <input type="text"
                                            name="demandeur" _size="10"
                                            value="<?=$demandeur;?>">
                                    </td>
                                    <td class="TDFormTitre"
                                        align="right">
                                        Demandeur AXN&nbsp;
                                        <input type="text"
                                            name="demandeur_axn"
                                            size="40"
                                            value="<?=$demandeur_axn;?>">
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
				<?=$FormSeparator;?>
				<tr>
                        <td class="TDFormTitre">Problème</td>
                        <td colspan="2">
                            <table width="100%" border="0"
                                cellspacing="02" cellpadding="0">
                                <tr>
                                    <td class="TDFormData">
                                        <input type="radio"
                                            name="probleme"
                                            id="probleme_1"
                                            value="Mineur"
                                            <? if ($probleme == "Mineur" || $id_demande_tache == "") { ?>
                                            checked <? } ?>>
                                        Mineur
                                    </td>
                                    <td class="TDFormData">
                                        <input type="radio"
                                            name="probleme"
                                            id="probleme_2"
                                            value="Majeur"
                                            <? if ($probleme == "Majeur") { ?>
                                            checked <? } ?>>
                                        Majeur
                                    </td>
                                    <td class="TDFormData">
                                        <input type="radio"
                                            name="probleme"
                                            id="probleme_3"
                                            value="Bloquant"
                                            <? if ($probleme == "Bloquant") { ?>
                                            checked <? } ?>>
                                        Bloquant
                                    </td>
                                    <td class="TDFormData">
                                        <input type="radio"
                                            name="probleme"
                                            id="probleme_4"
                                            value="Préventif"
                                            <? if ($probleme == "Préventif") { ?>
                                            checked <? } ?>>
                                        Préventif
                                    </td>
                                </tr>
                            </table>

                    </tr>
                    <tr>
                        <td class="TDFormTitre" valign="top">
                            Description
                            <div class="TDFormData"
                                style="font-size: 10px;">Notez ici la
                                description détaillée du problème</div>
                        </td>
                        <td class="TDFormData">
                            <textarea cols="79" rows="4"
                                name="description_tache"><?=$description_tache;?></textarea>
                        </td>
                    </tr>
<?
if ($Log_ClientADM == 1){
?>
				<?=$FormSeparator;?>
				<tr>
                        <td class="TDFormTitre" colspan="2">
                            <input type="radio"
                                name="validation_adm_client" value="1"
                                <? if ($validation_adm_client == 1) { ?>
                                checked <? } ?>
                                <? if ($Log_ClientADM == 0){?>
                                onclick="alert('Seul un administrateur peut valider ou non la demande');return false;"
                                <? } ?>>
                            Demande validée par l'administrateur, à réaliser par AXN
                        </td>
                    </tr>
                    <tr>
                        <td class="TDFormTitre" colspan="2">
                            <input type="radio"
                                name="validation_adm_client" value="2"
                                <? if ($validation_adm_client == 2) { ?>
                                checked <? } ?>
                                <? if ($Log_ClientADM == 0){?>
                                onclick="alert('Seul un administrateur peut valider ou non la demande');return false;"
                                <? } ?>>
                            Demande refusée par l'administrateur
                        </td>
                    </tr>
                    <tr>
                        <td class="TDFormTitre" colspan="2">
                            <input type="radio"
                                name="validation_adm_client" value="0"
                                <? if ($validation_adm_client == 0) { ?>
                                checked <? } ?>
                                <? if ($Log_ClientADM == 0){?>
                                onclick="alert('Seul un administrateur peut valider ou non la demande');return false;"
                                <? } ?>>Demande non lue par l'administrateur
					<?Descript("<br>Tant que la demande n'est pas validée par l'administateur, elle n'est pas envoyée à AXN");?>
					</td>
                    </tr>
<?
}else{
?>
						<input type="hidden" name="validation_adm_client" value="0">
<?
}
?>
			</table>
<?
	if ($ReadOnly == "") {
?>
			<div align="center" style="padding-top: 10px;">
                    <div
                        style="background-color: #FFEEC6; width: 300px; height: 40px; border: solid 1px #E0AD37; padding-top: 8px;">
                        <input type="checkbox" name="chk_envoi_mail"
                            value="1">
                        Envoyer l'intervention par e-mail
                    </div>
                </div>
<?
	} else {
?>
					<input type="hidden" name="chk_envoi_mail" value="1">
<?
}
?>
			<br>
                <table width="100%" border="0" cellspacing="2"
                    cellpadding="0"
                    style="border: solid 1px #E0AD37; background-color: #fdeabc;">
                    <tr>
                        <td class="TDFormTitre">Cadre réservé AXN</td>
                        <td class="TDFormTitre" align="center">
                            &Eacute;tat
                            <select name="id_etat_fk"
                                class="<?=$ClassForm;?>" <?=$Disabled;?>>
                                <option value="">Choisissez un état</option>
                                <option value="">----------------------------------------</option>
<?
	$query = "SELECT * FROM ".$TblListe." WHERE famille = 'Etat_tache' ORDER BY ordre, libelle";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if ($data["id_liste"] == $id_etat_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
							<option value="<?= $data["id_liste"];?>" <?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
	}
?>
						</select>
                        </td>
                        <td class="TDFormTitre" align="center">
                            N° d'affaire
                            <input type="text" name="num_affaire"
                                class="<?=$ClassForm;?>" <?=$ReadOnly;?>
                                size="10" value="<?=$num_affaire;?>">
                        </td>
                    </tr>
                </table>
                <br>
<?
		WriteBTNForm(true, $ShortFileName);
		echo "<br>";

// Fichiers attachés à la demande (la demande doit au préalable avoir été enregistrée)
if ($_GET['id_demande_tache']) {
    $parametre_pop_demande = '?fichier_attache_a=demande&id_demande_intervention='.$_GET['id_demande_tache'];
?>
    <table>
        <tr>
            <td class="TDFormTitre" valign="top">
				Fichiers attachés à votre demande
                <div style="margin-top:10px;margin-left:10px;">
                <a href="javascript:popup('clt_tache_fichier_pop.php<?php echo $parametre_pop_demande; ?>', 'pop_AddTo_CommonData', 'yes', 400, 220, 'yes', 1)"><img src="img/folder2.gif" align="absmiddle" border="0">&nbsp;Ajouter un fichier</a>
                </div>
            </td>
            <td class="TDFormData">
<?php
	$sql_files 		= "SELECT * FROM ".$TblDemandeInter_file." WHERE id_demande_tache_fk = ".$_GET['id_demande_tache']." ORDER BY id_fichier";
	$result_files	= mysql_query($sql_files);
	if (mysql_num_rows($result_files) == 0){
        echo 'Aucun fichier';
    } else {
		echo '<table _width="100%" border="0" cellspacing="01" cellpadding="01" class="LibelleConnect">';
		while ($files = mysql_fetch_array($result_files)) {
			$path_parts = pathinfo($files["nom_fichier"]);
			$extension	= $path_parts["extension"];
?>
						<tr>
     						<td valign="top"><img src="img/ico_modif.gif" class="ImgClick" alt="Modifier" onclick="popup('clt_tache_fichier_pop.php<?php echo $parametre_pop_demande; ?>&id_fichier=<?php echo $files["id_fichier"]; ?>', 'pop_AddTo_CommonData', 'yes', 400, 220, 'yes', 1)"></td>
							<td valign="top"><a href="<?php echo $parametre_pop_demande; ?>&id_fichier=<?php echo $files["id_fichier"]; ?>&id_intervention=<?php echo isset($_GET['id_intervention']) ? $_GET['id_intervention'] : '' ; ?>&mode=supprimer_fichier" onclick="return confirm('Supprimer définitivement le fichier ?');"><img src="img/ico_trash.gif" alt="Supprimer" border="0"></a></td>
                            <td>
								<a href="clt_tache_fichier_telechargement.php<?php echo $parametre_pop_demande; ?>&id_fichier=<?php echo $files["id_fichier"]; ?>&mode=telecharger_fichier"><?php echo $files["titre_fichier"]; ?></a>
								<span style="color:#585858">(<?php echo $files["nom_fichier"]; ?>)</span>
							</td>
						</tr>
<?php
		}
?>
    </table>
<?php
	}
?>
<?php } else { ?>
        <span>Pour associer des fichiers à cette demande, vous devez préalablement l'enregistrer.</span>
<?php }
// / fin fichiers attachés à la demande


		WriteBoxData2End();
?>
		</form>
<?
		// / Formulaire de demande d'intervention
?>
</table>

<br>


<?
if ($id_intervention != ""){
	$query = "SELECT * FROM ".$TblIntervention." LEFT JOIN ".$TblSite." ON id_site_fk = id_site WHERE id_intervention = ".$id_intervention;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)	{
		$data = mysql_fetch_array($result);
		$id_demande_tache_fk		= $data["id_demande_tache_fk"];
		$date_realisation 			= dateUStoFR($data["date_realisation"]);
		$num_intervention_demande	= $data["num_intervention_demande"];
		$sujet     					= $data["sujet"];
		$id_client_logiciel_fk 		= $data["id_client_logiciel_fk"];
		$sujet_install				= $data["sujet_install"];
		$sujet_maintenance			= $data["sujet_maintenance"];
		$sujet_formation			= $data["sujet_formation"];
        $id_objet_compte_rendu_fk   = $data["id_objet_compte_rendu_fk"];
		$compte_rendu     			= $data["compte_rendu"];
		// si negatif
		if (substr($data["temps_intervention"], 0, 1) == "-"){
			$temps_intervention_H 	= substr($data["temps_intervention"], 0, 3);
			$temps_intervention_M	= substr($data["temps_intervention"], 4, 2);
		}else{
			$temps_intervention_H	= substr($data["temps_intervention"], 0, 2);
			$temps_intervention_M	= substr($data["temps_intervention"], 3, 2);
		}
		$temps_trajet_H				= substr($data["temps_trajet"], 0, 2);
		$temps_trajet_M				= substr($data["temps_trajet"], 3, 2);
		$pieces_vente				= $data["pieces_vente"];
		$commentaire_axn			= $data["commentaire_axn"];
		$date_mail			        = dateUStoFR($data["date_mail"]);
		$destinataires_mail			= $data["destinataires_mail"];
		$id_site_fk					= $data["id_site_fk"];
		$id_cm_fk					= $data["id_cm_fk"];
		$hors_decompte_cm 			= $data["hors_decompte_cm"];

		$MsgErr = "";
	}else{
		$MsgErr = "<div align=\"center\" class=\"BOErr\">Erreur</div>";
	}
}else{
	//Si c'est une nouvelle intervention
	$temps_intervention_H		= "00";
	$temps_intervention_M		= "00";
	$temps_trajet_H				= "00";
	$temps_trajet_M				= "00";
}

if ($id_intervention != "" || $new_intervention != ""){
	if ($id_intervention != ""){
?>
	<table width="95%" align="center" border="0" cellspacing="0"
                cellpadding="0">
                <tr>
                    <td align="right">
                        <?php if (!empty($_SESSION["Log_login"]) && $LogProfil == "ADM") { ?>
                            <a href="clt_tache_mail.php?id_demande_tache=<?=$id_demande_tache;?>&id_intervention=<?=$id_intervention;?>">Envoyer par e-mail&nbsp;<img src="img/ico_mail.gif" alt="Envoyer par mail la fiche d'intervention" border="0" /></a>
                            <br />
                        <?php } ?>
						<a href="clt_tache_pdf.php?id_demande_tache=<?=$id_demande_tache;?>&id_intervention=<?=$id_intervention;?>" target="_blank">Format PDF&nbsp;<img src="img/icone_pdf.gif" alt="Imprimer la fiche d'intervention" border="0" height="15px" /></a>
						<a href="clt_tache_print_html.php?id_demande_tache=<?=$id_demande_tache;?>&id_intervention=<?=$id_intervention;?>">(HTML)</a>
                    </td>
                </tr>
            </table>
<?
	}
	if ($new_intervention != "") {
		$title = "Création d'un nouveau compte rendu";
		$id_cm_fk = '-1';
	} else {
		$title = "Modification du compte rendu N° ".$num_tache_client." - ".$num_intervention_demande;
	}
?>
<br>
            <form action="<?= $FileName ?>" method="post" name="frm2"
                onsubmit="return CheckForm2()">
                <input type="hidden" name="hid_frm2" value="1">
<?
		// Formulaire de compte-rendu d'intervention
		WriteBoxData2Begin("", "&nbsp;".$title, "", "ico_new.gif", "Nouvelle demande d'intervention", "self.location.href='".$ShortFileName."?id_demande_tache=".$id_demande_tache."&new_intervention=new'");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="0"
                    class="TDDataListTacheTerminee"
                    _style="border:solid 1px green;">
                    <tr>
                        <td class="TDFormTitre" nowrap>Date
                            d'intervention&nbsp;</td>
                        <td>
                            <input type="text" name="date_realisation"
                                class="<?=$ClassForm;?>" <?=$ReadOnly;?>
                                size="10"
                                value="<?=$date_realisation;?>"
                                title="Double-cliquez pour inscrire la date du jour"
                                onDblClick="if (this.readOnly == false){this.value='<?=date("d/m/Y");?>';}"><?Descript("jj/mm/aaaa");?></td>
                        <td class="TDFormTitre" align="right">
                            CM
                            <select name="id_cm_fk" id="id_cm_fk"
                                class="<?=$ClassForm;?>" <?=$Disabled;?>
                                onChange="this.form.submit()">
<?
    if ($id_intervention == "")
    {
        $SQL_date = " AND date_debut <= '".date("Y-m-d")."' AND date_fin >= '".date("Y-m-d")."'";
    }
    else
    {
        $SQL_date = " AND date_debut <= '".dateFRtoUS($date_realisation)."' AND date_fin >= '".dateFRtoUS($date_realisation)."'";
    }
	if ($id_cm_fk != "") {$SQL_OR_id_cm =  "OR id_cm = ".$id_cm_fk;} else {$SQL_OR_id_cm = "";}
	$query = "SELECT * FROM ".$TblCM.$SQL_WhereClient.$SQL_date.$SQL_OR_id_cm;
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result)){
		if (
			$data["id_cm"] == $id_cm_fk // cas id_cm_fk en bdd
			|| $id_cm_fk == '-1' // cas nouveau compte-rendu, sélection du premier item de la liste
			|| ( is_null($id_cm_fk) && $hors_decompte_cm = '0') // cas aucune sélection en bdd
		) { $Selected = " selected";} else { $Selected = "_"; }
?>
							<option value="<?= $data["id_cm"];?>" <?=$Selected;?>>N°<?= $data["num_cm"]; ?></option>
<?
	}
?>
							<option value="0" <?if( (is_null($id_cm_fk)||$id_cm_fk == "") && $hors_decompte_cm = '1'){?> selected <?}?>>Hors
                                    CM</option>
                            </select>
                        </td>
                        <td class="TDFormTitre" nowrap align="center">
                            Lieu d'intervention
                            <select name="lieu"
                                _style="visibility:hidden;"
                                class="<?=$ClassForm;?>" <?=$Disabled;?>
                                onChange="id_site_fk.value=this.value.substring(9);change_temps_trajet();">
                                <!-- add_time(); -->
                                <option value="00:00:00/0"></option>


<?
	$query = "SELECT * FROM ".$TblSite." LEFT JOIN ".$TblSiteCM." ON id_site = id_site_fk ".$SQL_WhereClient." AND id_cm_fk = '".$id_cm_fk."' ORDER BY nom_site";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if ($data["id_site"] == $id_site_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
							<option value="<?= $data["frais"]; ?>/<?= $data["id_site"]; ?>"
                                    <?= $Selected;?>><?= $data["nom_site"]; ?></option>
<?	} ?>
						</select>
                            <input type="hidden" name="id_site_fk"
                                class="<?=$ClassForm;?>" size="1"
                                value="<?=$id_site_fk?>">
                        </td>
                    </tr>
                    <tr>
                        <td colspan="4" align="center">
                            <br>
                            <table width="95%" border="0"
                                cellspacing="0" cellpadding="2">
                                <tr>
                                    <td align="center" valign="top"
                                        nowrap class="TDFormTitre"></td>
                                    <td class="TDFormTitre" valign="top"
                                        nowrap>&nbsp;&nbsp;Intervenants</td>
                                    <td class="TDFormTitre" valign="top"
                                        nowrap align="center">Sur site</td>
                                    <td class="TDFormTitre" valign="top"
                                        nowrap align="center">Au bureau</td>
                                </tr>

<?
	if ($new_intervention == ""){
		//$query = "SELECT * FROM ".$TblIntervenant." LEFT JOIN ".$TblInterTache." ON id_intervenant_fk = id_intervenant WHERE id_intervention_fk = ".$id_intervention." ORDER BY nom, prenom";
		$query = "SELECT * FROM ".$TblIntervenant." LEFT JOIN ".$TblInterTache." ON id_intervenant_fk = id_intervenant WHERE id_intervention_fk = ".$id_intervention." ORDER BY nom, prenom";
		$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$nb_intervenant = 0;
		while ($data = mysql_fetch_array($result)){
			$id_intervenant 	= $data["id_intervenant"];
			// si negatif
			if (substr($data["temps_intervention_site"], 0, 1) == "-"){
				$H_site 	= substr($data["temps_intervention_site"], 0, 3);
				$M_site			= substr($data["temps_intervention_site"], 4, 2);
			}else{
				$H_site 	= substr($data["temps_intervention_site"], 0, 2);
				$M_site		= substr($data["temps_intervention_site"], 3, 2);
			}
			// si negatif
			if (substr($data["temps_intervention_bureau"], 0, 1) == "-"){
				$H_bureau	= substr($data["temps_intervention_bureau"], 0, 3);
				$M_bureau	= substr($data["temps_intervention_bureau"], 4, 2);
			}else{
				$H_bureau	= substr($data["temps_intervention_bureau"], 0, 2);
				$M_bureau	= substr($data["temps_intervention_bureau"], 3, 2);
			}
			if ($id_intervenant == $data["id_intervenant"]) { $checked = " checked"; } else { $checked = ""; }
			$tbl_id_intervenant[$nb_intervenant] = $id_intervenant;
			$nb_intervenant++;
?>


							<tr onMouseOver="this.className='TDDataListTacheOver'"
                                    onMouseOut="this.className=''">
                                    <td align="center"><?if ($LogProfil == "ADM") {?><img
                                            src="img/Supprim.gif"
                                            style="cursor: hand; cursor: pointer;"
                                            onClick="suppression_intervenant('<?php echo $id_intervenant;?>','<?php echo $data["nom"];?>','<?php echo $data["prenom"];?>');">
                                        <input type="hidden"
                                            id="del_<?= $id_intervenant; ?>"
                                            name="del_<?= $id_intervenant; ?>"><?}?>
								</td>
                                    <td class="TDFormData" nowrap><?= strtoupper($data["nom"])." ".$data["prenom"]; ?></td>
                                    <td class="TDFormData"
                                        align="center" nowrap>
                                        <input type="text"
                                            name="H_site_<?= $id_intervenant; ?>"
                                            id="H_site_<?= $id_intervenant; ?>"
                                            class="<?=$ClassForm;?>"
                                            <?=$ReadOnly;?> size="1"
                                            maxlength="3"
                                            style="text-align: center;"
                                            value="<?=$H_site;?>"
                                            onKeyUp="heure(this.value);"
                                            <?if ($LogProfil == "ADM") {?>
                                            onFocus="sauvegarde_valeur(this.value,'H_site_<?= $id_intervenant; ?>');"
                                            <?}?>
                                            onBlur="load_valeur(this.value,'H_site_<?= $id_intervenant; ?>');">
                                        h
                                        <input type="text"
                                            name="M_site_<?= $id_intervenant; ?>"
                                            id="M_site_<?= $id_intervenant; ?>"
                                            class="<?=$ClassForm;?>"
                                            <?=$ReadOnly;?> size="1"
                                            maxlength="2"
                                            style="text-align: center;"
                                            value="<?=$M_site;?>"
                                            onKeyUp="minute(this.value);"
                                            <?if ($LogProfil == "ADM") {?>
                                            onFocus="sauvegarde_valeur(this.value,'M_site_<?= $id_intervenant; ?>');"
                                            <?}?>
                                            onBlur="load_valeur(this.value,'M_site_<?= $id_intervenant; ?>');">
                                    </td>
                                    <td class="TDFormData"
                                        align="center" nowrap>
                                        <input type="text"
                                            name="H_bureau_<?= $id_intervenant; ?>"
                                            id="H_bureau_<?= $id_intervenant; ?>"
                                            class="<?=$ClassForm;?>"
                                            <?=$ReadOnly;?> size="1"
                                            maxlength="3"
                                            style="text-align: center;"
                                            value="<?=$H_bureau;?>"
                                            onKeyUp="heure(this.value);"
                                            <?if ($LogProfil == "ADM") {?>
                                            onFocus="sauvegarde_valeur(this.value,'H_bureau_<?= $id_intervenant; ?>');"
                                            <?}?>
                                            onBlur="load_valeur(this.value,'H_bureau_<?= $id_intervenant; ?>');">
                                        h
                                        <input type="text"
                                            name="M_bureau_<?= $id_intervenant; ?>"
                                            id="M_bureau_<?= $id_intervenant; ?>"
                                            class="<?=$ClassForm;?>"
                                            <?=$ReadOnly;?> size="1"
                                            maxlength="2"
                                            style="text-align: center;"
                                            value="<?=$M_bureau;?>"
                                            onKeyUp="minute(this.value);"
                                            <?if ($LogProfil == "ADM") {?>
                                            onFocus="sauvegarde_valeur(this.value,'M_bureau_<?= $id_intervenant; ?>');"
                                            <?}?>
                                            onBlur="load_valeur(this.value,'M_bureau_<?= $id_intervenant; ?>');">
                                    </td>
                                </tr>
<?
		}
	}
?>
							<tr>
                                    <td></td>
                                    <td>
                                        <select name="new_intervenant"
                                            _style="visibility:hidden;"
                                            class="<?=$ClassForm;?>"
                                            <?=$Disabled;?>
                                            onChange="this.form.submit()">
                                            <option value="">Ajouter un
                                                intervenant</option>
<?
	$query = "SELECT * FROM ".$TblIntervenant." WHERE actif_axn = '1' ORDER BY nom, prenom";
	$result2 = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result2))
	{
?>
										<option value="<?= $data["id_intervenant"]; ?>"><?= strtoupper($data["nom"])." ".$data["prenom"]; ?></option>
<?	} ?>
									</select>
                                    </td>
                                    <td colspan="2" class="TDFormData"
                                        align="center">
                                        + trajet
                                        <input type="text"
                                            name="trajet_H"
                                            id="trajet_H"
                                            class="<?=$ClassForm;?>"
                                            <?//if($id_cm_fk != 0){echo "ReadOnly";}?>
                                            size="1"
                                            style="text-align: center;"
                                            value="<?=$temps_trajet_H;?>"
                                            onKeyUp="heure(this.value);"
                                            <?if ($LogProfil == "ADM" && (is_null($id_cm_fk) && $hors_decompte_cm = '1')) {?>
                                            onFocus="sauvegarde_valeur(this.value,'trajet_H');"
                                            <?}?>
                                            onBlur="load_valeur(this.value,'trajet_H');">
                                        h
                                        <input type="text"
                                            name="trajet_M"
                                            id="trajet_M"
                                            class="<?=$ClassForm;?>"
                                            <?//if($id_cm_fk != 0){echo "ReadOnly";}?>
                                            size="1"
                                            style="text-align: center;"
                                            value="<?=$temps_trajet_M;?>"
                                            onKeyUp="minute(this.value);"
                                            <?if ($LogProfil == "ADM" && (is_null($id_cm_fk) && $hors_decompte_cm = '1')) {?>
                                            onFocus="sauvegarde_valeur(this.value,'trajet_M');"
                                            <?}?>
                                            onBlur="load_valeur(this.value,'trajet_M');">
                                        min
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2"></td>
                                    <td colspan="2" class="TDFormTitre"
                                        align="center">
                                        &nbsp;&nbsp;Total&nbsp;&nbsp;&nbsp;
                                        <input type="text"
                                            name="temps_H"
                                            class="<?=$ClassForm;?>"
                                            ReadOnly size="1"
                                            style="text-align: center; background-color: #F3F3EF;"
                                            value="<?=$temps_intervention_H;?>">
                                        h
                                        <input type="text"
                                            name="temps_M"
                                            class="<?=$ClassForm;?>"
                                            ReadOnly size="1"
                                            style="text-align: center; background-color: #F3F3EF;"
                                            value="<?=$temps_intervention_M;?>">
                                        min
                                    </td>
                                </tr>
                            </table>
                            <br>
                        </td>
                    </tr>
				<?=$FormSeparator;?>
				<tr>
                        <td class="TDFormTitre" valign="top"
                            _width="20%">Sujet de l'intervention</td>
                        <td class="TDFormData" colspan="3">
                            <table width="100%" border="0"
                                cellspacing="02" cellpadding="0">
                                <tr>
                                    <td class="TDFormData">
                                        <input type="radio" name="sujet"
                                            id="sujet_1"
                                            onclick="ShowLogicielList('off');"
                                            value="Matériel"
                                            <? if ($sujet == "Matériel") { ?>
                                            checked <? } ?>
                                            <?=$Disabled;?>>
                                        Matériel
                                        <br>
                                        <input type="radio" name="sujet"
                                            id="sujet_2"
                                            onclick="ShowLogicielList('off');"
                                            value="Réseau"
                                            <? if ($sujet == "Réseau") { ?>
                                            checked <? } ?>
                                            <?=$Disabled;?>>
                                        Réseau
                                        <br>
                                        <input type="radio" name="sujet"
                                            id="sujet_3"
                                            onclick="ShowLogicielList('on');"
                                            value="Logiciel"
                                            <? if ($sujet == "Logiciel") { ?>
                                            checked <? } ?>
                                            <?=$Disabled;?>>
                                        Logiciel
                                        <select
                                            name="id_client_logiciel_fk"
                                            class="<?=$ClassForm;?>"
                                            <?=$Disabled;?>>
                                            <option value="">Choisissez
                                                un logiciel</option>
                                            <option value="">----------------------------------------</option>
<?
	$query = "SELECT libelle, nom_logiciel, id_client_logiciel FROM ".$TblCLTLogiciel." LEFT JOIN ".$TblLogiciel." ON id_logiciel = id_logiciel_fk LEFT JOIN ".$TblListe." ON id_liste = id_editeur_fk ".$SQL_WhereClient." ORDER BY libelle";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if ($data["id_client_logiciel"] == $id_client_logiciel_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
										<option value="<?= $data["id_client_logiciel"]; ?>"
                                                <?=$Selected;?>><?= $data["libelle"]." ".$data["nom_logiciel"]; ?></option>
<?
	}
?>
									</select>
                                        <br>
                                        <input type="radio" name="sujet"
                                            id="sujet_4"
                                            onclick="ShowLogicielList('off');"
                                            value="Utilisateur"
                                            <? if ($sujet == "Utilisateur") { ?>
                                            checked <? } ?>
                                            <?=$Disabled;?>>
                                        Utilisateur
                                    </td>
                                    <td class="TDFormData" valign="top">
                                        <input type="checkbox"
                                            name="sujet_install"
                                            value="1"
                                            <? if ($sujet_install == 1) { ?>
                                            checked <? } ?>
                                            <?=$Disabled;?>>
                                        Installation
                                        <br>
                                        <input type="checkbox"
                                            name="sujet_maintenance"
                                            value="1"
                                            <? if ($sujet_maintenance == 1) { ?>
                                            checked <? } ?>
                                            <?=$Disabled;?>>
                                        Maintenance
                                        <br>
                                        <input type="checkbox"
                                            name="sujet_formation"
                                            value="1"
                                            <? if ($sujet_formation == 1) { ?>
                                            checked <? } ?>
                                            <?=$Disabled;?>>
                                        Formation
                                        <br>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="TDFormTitre" valign="top"
                            _width="20%">
                            Objet
                        </td>
                        <td class="TDFormData" valign="top" colspan="3">
                            <select
                                    name="id_objet_compte_rendu_fk"
                                    class="<?=$ClassForm;?>"
                                <?=$Disabled;?>>
                                <option value="">Choisissez
                                    un objet</option>
                                <option value="">----------------------------------------</option>
                                <?
                                $query = "SELECT id_objet_compte_rendu, designation FROM ".$TblObjetsCompteRendu." WHERE id_client_fk = ".$_SESSION['Log_id_client']." AND t19_actif = 1 ORDER BY designation";
                                $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
                                while ($data = mysql_fetch_array($result))
                                {
                                    if ($data["id_objet_compte_rendu"] == $id_objet_compte_rendu_fk) { $Selected = " selected"; } else { $Selected = ""; }
                                    ?>
                                    <option value="<?= $data["id_objet_compte_rendu"]; ?>"
                                        <?=$Selected;?>><?= $data["designation"]; ?></option>
                                    <?
                                }
                                ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td class="TDFormTitre" valign="top"
                            _width="20%">
                            Compte rendu
                            <div class="TDFormData"
                                style="font-size: 10px;">Notez ici la
                                résolution du problème et les
                                propositions d'évolution éventuelles</div>
                        </td>
                        <td class="TDFormData" valign="top" colspan="3">
                            <textarea cols="74" rows="12"
                                name="compte_rendu"
                                class="<?=$ClassForm;?>" <?=$ReadOnly;?>><?=$compte_rendu;?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <td class="TDFormTitre" valign="top"
                            _width="20%">Pièce(s) de vente associée(s)</td>
                        <td class="TDFormData" valign="top" colspan="3">
                            <input type="text" name="pieces_vente"
                                class="<?=$ClassForm;?>" <?=$ReadOnly;?>
                                size="98" value="<?=$pieces_vente;?>">
                            <div class="TDFormData"
                                style="font-size: 10px;">Notez ici les
                                N° de devis, de BL (...) qui concernent
                                cette intervention</div>
                        </td>
                    </tr>
<?
	if ($ReadOnly != "readonly") {
?>
					<td class="TDFormTitre" valign="top" _width="20%">Commentaire AXN</td>
                    <td class="TDFormData" valign="top" colspan="3">
                        <textarea cols="74" rows="4"
                            name="commentaire_axn"
                            class="<?=$ClassForm;?>"><?=$commentaire_axn;?></textarea>
                    </td>
                    </tr>
                    <tr>
                        <td class="TDFormTitre">Accord client</td>
                        <td class="TDFormData" colspan="3">
                            <?php if ($date_mail == '00/00/0000' && empty($destinataires_mail)) { ?>
                                Fiche jamais envoyée par e-mail.
                            <?php } else { ?>
                                Fiche envoyée par e-mail le <?php echo $date_mail; ?> aux destinataires suivants : <?php echo htmlspecialchars($destinataires_mail, ENT_COMPAT | ENT_HTML401, "ISO-8859-1"); ?>
                            <?php } ?>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="4" align="center">
                            <br>
                            <input type="submit" name="submit2"
                                value="Enregistrer" class="BTNValidOff"
                                onMouseOver="this.className='BTNValidOver';"
                                onMouseOut="this.className='BTNValidOff';">
                            <input type="reset" name="reset2"
                                value="Annuler" class="BTNAnnulOff"
                                onMouseOver="this.className='BTNAnnulOver';"
                                onMouseOut="this.className='BTNAnnulOff';">
                            <br>
                            &nbsp;
                        </td>
                    </tr>
<?php
	}
?>
        </form>

<?php

// Fichiers attachés au compte-rendu (ce dernier doit au préalable avoir été enregistré)
if ($_GET['id_intervention']) {

    $parametre_pop_intervention = '?fichier_attache_a=intervention&id_intervention='.$_GET['id_intervention'];
?>
    <table
                    cla_ss="TDDataListTacheTerminee">
        <tr>
            <td class="TDFormTitre" valign="top">
				Fichiers attachés au compte-rendu d'intervention
<?
	if ($ReadOnly == "") {
?>
                <div style="margin-top:10px;margin-left:10px;">
                <a href="javascript:popup('clt_tache_fichier_pop.php<?php echo $parametre_pop_intervention; ?>', 'pop_AddTo_CommonData', 'yes', 400, 220, 'yes', 1)"><img src="img/folder2.gif" align="absmiddle" border="0">&nbsp;Ajouter un fichier</a>
                </div>
<?php
	}
?>
            </td>
            <td class="TDFormData">
<?php
	$sql_files 		= "SELECT * FROM ".$TblIntervention_file." WHERE id_intervention_fk = ".$_GET['id_intervention']." ORDER BY id_fichier";
	$result_files	= mysql_query($sql_files);
	if (mysql_num_rows($result_files) == 0){
        echo 'Aucun fichier';
    } else {
		echo '<table _width="100%" border="0" cellspacing="01" cellpadding="01" class="LibelleConnect">';
		while ($files = mysql_fetch_array($result_files)) {
			$path_parts = pathinfo($files["nom_fichier"]);
			$extension	= $path_parts["extension"];
?>
						<tr>
<?
			if ($ReadOnly == "") {
?>
							<td valign="top"><img src="img/ico_modif.gif" class="ImgClick" alt="Modifier" onclick="popup('clt_tache_fichier_pop.php<?php echo $parametre_pop_intervention; ?>&id_fichier=<?php echo $files["id_fichier"]; ?>', 'pop_AddTo_CommonData', 'yes', 400, 220, 'yes', 1)"></td>
							<td valign="top"><a href="<?php echo $parametre_pop_intervention; ?>&id_fichier=<?php echo $files["id_fichier"]; ?>&id_demande_intervention=<?php echo $_GET["id_demande_tache"]; ?>&mode=supprimer_fichier" onclick="return confirm('Supprimer définitivement le fichier ?');"><img src="img/ico_trash.gif" alt="Supprimer" border="0"></a></td>
<?php
			}
?>
                            <td>
								<a href="clt_tache_fichier_telechargement.php<?php echo $parametre_pop_intervention; ?>&id_fichier=<?php echo $files["id_fichier"]; ?>&mode=telecharger_fichier"><?php echo $files["titre_fichier"]; ?></a>
								<span style="color:#585858">(<?php echo $files["nom_fichier"]; ?>)</span>
							</td>
						</tr>
<?php
		}
?>
    </table>
<?php
	}
?>
<?php
} else {
	if ($ReadOnly == "") {
?>
        <span>Pour associer des fichiers au compte-rendu, vous devez préalablement l'enregistrer.</span>
<?php
	}
}
// fin fichiers attachés à la demande

		WriteBoxData2End();
		// /Formulaire de compte-rendu d'intervention
?>
            </table>
<br>
<?
}
if ($id_demande_tache!=""){
			WriteBoxData2Begin("Intervention", "&nbsp;Interventions faisant suite à cette demande", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="01"
                id="Intervention">
                <tr class="TDDataListTitre">
                    <td nowrap>N°</td>
                    <td nowrap>Date</td>
                    <td nowrap>Lieu</td>
                    <td nowrap>Trajet</td>
                    <td nowrap>Temps</td>
                    <td nowrap><acronym title="Date d'envoi de la fiche d'intervention par e-mail">Date e-mail</acronym></td>
                </tr>
<?
$query = "SELECT * FROM ".$TblIntervention." LEFT JOIN ".$TblSite." ON id_site_fk = id_site WHERE id_demande_tache_fk = ".$id_demande_tache." ORDER BY num_intervention_demande";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_intervention'] == $data["id_intervention"]){$Class = "TDDataListOver";}
?>
				<tr class="<?=$Class;?>"
                    onMouseOver="this.className='TDDataListOver'"
                    onMouseOut="this.className='<?=$Class;?>'"
                    style="cursor: hand;"
                    onclick="self.location.href='<?=$ShortFileName;?>?id_demande_tache=<?= $id_demande_tache; ?>&id_intervention=<?= $data["id_intervention"]; ?><?php if ($_GET['filtre'] == 'all') { ?>&filtre=all<?php } ?>'">
                    <td nowrap><?= $num_tache_client." - ".$data["num_intervention_demande"]; ?></td>
                    <td nowrap><?= dateUStoFR($data["date_realisation"]); ?></td>
                    <td nowrap><?= $data["nom_site"]; ?></td>
                    <td><?= substr($data["temps_trajet"],0, strlen($data["temps_trajet"])-3); ?></td>
                    <td><?= substr($data["temps_intervention"],0, strlen($data["temps_intervention"])-3); ?></td>
                    <td><?php if ($data["date_mail"] == '0000-00-00' && empty($data["destinataires_mail"])) { echo"-"; } else { echo dateUStoFR($data["date_mail"]); } ?></td>
                </tr>
<?
}
?>

			</table>
            <table width="100%" _align="right" border="0"
                cellspacing="0" cellpadding="0">
                <tr>
                    <td class="LibelleConnect">Cliquez sur Nouveau pour
                        créer un compte rendu</td>
                    <td align="right">
                        <input type="button" name="new" value="Nouveau"
                            class="BTNNewOff"
                            onMouseOver="this.className='BTNNewOver';"
                            onMouseOut="this.className='BTNNewOff';"
                            onclick="self.location.href='<?=$ShortFileName;?>?id_demande_tache=<?=$id_demande_tache;?>&new_intervention=new<?php if ($_GET['filtre'] == 'all') { ?>&filtre=all<?php } ?>'">
                    </td>
                </tr>
            </table>
<?
			WriteBoxData2End();
}
?>

<br />
<table border="0" width="100%" cellspacing="0" cellpadding="2" align="center">
    <tr>
        <td>
            <form name="recherche" id="recherche" action="<?= $FileName ?>" method="post">
                <?php WriteBoxData2Begin("Recherche", "&nbsp;Recherche", "", "", "", ""); ?>
			    <table width="100%" border="0" cellspacing="01" cellpadding="01" id="Recherche">
			         <tr class="TDDataListTitre">
			             <td>
			                 <input name="mots" id="mots" value="<?php echo $_SESSION["mots-recherche"];?>" size="50" /><br />
			                 <a href="<?php echo $_SERVER['PHP_SELF'].'?'.(empty($_SERVER['QUERY_STRING']) ? '' : $_SERVER['QUERY_STRING'].'&'); ?>annuler_recherche=1" title="Annuler la recherche">Annuler la recherche</a>
			             </td>
			             <td class="TDFormData" style="font-size:10px;">
			                 <input type="checkbox" name="titre" id="titre" value="1" <?php if (!isset($_SESSION['titre-recherche']) || $_SESSION['titre-recherche'] == 1) { ?>checked="checked"<?php } ?> /> Titre et n° d'affaire de la demande d'intervention<br />
			                 <input type="checkbox" name="description" id="description" value="1" <?php if (!isset($_SESSION['description-recherche']) || $_SESSION['description-recherche'] == 1) { ?>checked="checked"<?php } ?> /> Description de la demande d'intervention<br />
			                 <input type="checkbox" name="compte-rendu" id="compte-rendu" value="1" <?php if (!isset($_SESSION['compte-rendu-recherche']) || $_SESSION['compte-rendu-recherche'] == 1) { ?>checked="checked"<?php } ?> /> Compte rendu de l'intervention
			             </td>
				         <td><input type="Submit" value="Rechercher" name="recherche" class="BTNValidOff"></td>
				     </tr>
				</table>
                <?php WriteBoxData2End(); ?>
			</form>
		</td>
	</tr>
</table>


<?php if ($_GET['filtre'] == 'all') { ?>
    <a href="<?php echo str_replace(array('?filtre=all', '&filtre=all'), array('', ''), $_SERVER['REQUEST_URI']); ?>">Afficher uniquement les demandes d'intervention en cours</a>
<?php } else { ?>
    <a href="<?php echo $_SERVER['PHP_SELF'].'?'.(empty($_SERVER['QUERY_STRING']) ? '' : $_SERVER['QUERY_STRING'].'&'); ?>filtre=all">Afficher les demandes terminées</a>
<?php } ?>
<br /><br />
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
		frm.id_element_telecom_fk.disabled 	= true;
	}
	if (frm.type_materiel_1.checked == true)
	{
		frm.id_poste_fk.disabled 			= false;
		frm.id_imprimante_fk.disabled 		= true;
		frm.id_element_reseau_fk.disabled 	= true;
		frm.id_element_telecom_fk.disabled 	= true;
	}
	if (frm.type_materiel_2.checked == true)
	{
		frm.id_poste_fk.disabled 			= true;
		frm.id_imprimante_fk.disabled 		= false;
		frm.id_element_reseau_fk.disabled 	= true;
		frm.id_element_telecom_fk.disabled 	= true;
	}
	if (frm.type_materiel_3.checked == true)
	{
		frm.id_poste_fk.disabled 			= true;
		frm.id_imprimante_fk.disabled 		= true;
		frm.id_element_reseau_fk.disabled 	= false;
        frm.id_element_telecom_fk.disabled 	= true;
    }
	if (frm.type_materiel_4.checked == true)
	{
		frm.id_poste_fk.disabled 			= true;
		frm.id_imprimante_fk.disabled 		= true;
		frm.id_element_reseau_fk.disabled 	= true;
		frm.id_element_telecom_fk.disabled 	= false;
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

function CheckForm(){
	// Date demande : obligatoire + format date
	if (CheckDate(frm.date_demande, 'Date de demande', true) == false) { return false; }

	// Choix obligatoire d'un poste si bouton radio poste sélectionné
	if (frm.type_materiel_1.checked == true && frm.id_poste_fk.value == ""){
		alert("Merci de choisir un poste");
		return false;
	}

	// Choix obligatoire d'une imprimante si bouton radio imprimante sélectionné
	if (frm.type_materiel_2.checked == true && frm.id_imprimante_fk.value == ""){
		alert("Merci de choisir une imprimante");
		return false;
	}

	// Choix obligatoire d'un élément réseau si bouton radio élément réseau sélectionné
	if (frm.type_materiel_3.checked == true && frm.id_element_reseau_fk.value == ""){
		alert("Merci de choisir un élément réseau");
		return false;
	}

	// Choix obligatoire d'un élément réseau si bouton radio élément réseau sélectionné
	if (frm.type_materiel_4.checked == true && frm.id_element_telecom_fk.value == ""){
		alert("Merci de choisir un élément télécom");
		return false;
	}
}



function heure(h){		// Vérifie le champ Heures
	if (h != ""){
		if (isNaN(h) && h != "-") {alert("Le champ \"Heures\" du temps passé n'est pas valide.\nFormat HH ou H (Numérique)");}
		else {add_time();}
	}
}

function minute(m){		// Vérifie le champ Minutes
	if (m != ""){
		if ((isNaN(m) && m != "-") || m > 59) {alert("Le champ \"Minutes\" du temps passé n'est pas valide.\nFormat MM ou M (Numérique et <= 59)");}
		else {add_time();}
	}
}

function add_time(){		// Fait la somme des temps d'intervention avec ajout du temps de trajet sous condition
	tps = 0, h = 0, m = 0;			//	On initialise les temps à zéro
	tps_site = 0, tps_bureau = 0;	//

	id_cm = '<?=$id_cm_fk;?>';

<? for ($j=0; $j<$nb_intervenant ; $j++){ ?>		// On boucle sur le nombre d'intervenants
	var negatif_site 	= frm2.H_site_<?=$tbl_id_intervenant[$j];?>.value;
	var negatif_bureau = frm2.H_bureau_<?=$tbl_id_intervenant[$j];?>.value;

	negatif_site 	= negatif_site.substring(0,1);
	negatif_bureau	= negatif_bureau.substring(0,1);

	if (negatif_site != "-"){negatif_site = "";}
	if (negatif_bureau != "-"){negatif_bureau = "";}

	tps_site = tps_site + parseFloat(negatif_site+frm2.M_site_<?=$tbl_id_intervenant[$j];?>.value) + (60 * parseFloat(frm2.H_site_<?=$tbl_id_intervenant[$j];?>.value));
	tps_bureau = tps_bureau + parseFloat(negatif_bureau+frm2.M_bureau_<?=$tbl_id_intervenant[$j];?>.value) + (60 * parseFloat(frm2.H_bureau_<?=$tbl_id_intervenant[$j];?>.value));
<?}?>
	tps = tps_site + tps_bureau		// Temps total en minutes
	//if (tps_site == 0){				// Si le temps sur site est égal a zéro on affiche un temps de trajet nulon ajoute le temps de trajet et on l'affiche
	//	document.frm2.trajet_M.value = '00';
	//	document.frm2.trajet_H.value = '00';
	//}else{
		//if (id_cm == 0){
			tps = tps + parseFloat(frm2.trajet_M.value) + (60 * parseFloat(frm2.trajet_H.value));
		//}else{						// Sinon on ajoute le temps de trajet et on l'affiche
		//	tps = tps + parseInt(frm2.lieu.value.substring(3,5)) + (60 * parseInt(frm2.lieu.value.substring(0,2)));
		//	document.frm2.trajet_M.value = parseInt(frm2.lieu.value.substring(3,5));
		//	document.frm2.trajet_H.value = parseInt(frm2.lieu.value.substring(0,2));
		//}
	//}									//	on récupere le temps

	m = tps % 60;						//  en minutes
	h = (tps - m)/60;					//  et en heures

	m 	=	m.toString();
	h	=	h.toString();
	var negatif 	= 	0;

	if (m.substring(0,1) == "-"){
		m		=	m.substring(1,m.length);
		negatif = 	1;
	}

	if (h.substring(0,1) == "-"){
		h		=	h.substring(1,h.length);
		negatif = 	1;
	}

	if (negatif == 1){h = "-"+h;}

	document.frm2.temps_M.value = m;	//
	document.frm2.temps_H.value = h;	//	on réactualise l'affichage du temps passé
}

function change_temps_trajet(){
	if (document.getElementById('id_cm_fk').value != 0){
		document.frm2.trajet_M.value = parseFloat(frm2.lieu.value.substring(3,5));
		document.frm2.trajet_H.value = parseFloat(frm2.lieu.value.substring(0,2));
		add_time();
	}
}

function CheckForm2(){
	// Date réalisation : obligatoire + format date
	if (CheckDate(frm2.date_realisation, 'Date de réalisation', true) == false) { return false; }
}

function suppression_intervenant(id_intervenant,nom,prenom){
	var msg = "Êtes-vous sur de vouloir supprimer l'intervenant " + nom + " " + prenom + " ?";
	if (confirm(msg)){
		var del = document.getElementById("del_"+id_intervenant);
		del.value='supprimer';
		frm2.submit();
	}
}

//-->
</SCRIPT>
<?
$filtre_recherche = " AND (";
$filtre_recherche .= ($_SESSION["titre-recherche"] == 1) ? "titre LIKE '%".$_SESSION["mots-recherche"]."%' OR num_affaire LIKE '%".$_SESSION["mots-recherche"]."%'" : "";
if ($filtre_recherche == " AND (")
{
    $filtre_recherche .= ($_SESSION["description-recherche"] == 1) ? "description_tache LIKE '%".$_SESSION["mots-recherche"]."%'" : "";
}
else
{
    $filtre_recherche .= ($_SESSION["description-recherche"] == 1) ? " OR description_tache LIKE '%".$_SESSION["mots-recherche"]."%'" : "";
}

if ($filtre_recherche == " AND (")
{
    $filtre_recherche .= ($_SESSION["compte-rendu-recherche"] == 1) ? "id_demande_tache IN (SELECT id_demande_tache_fk FROM ".$TblIntervention." WHERE id_demande_tache_fk = id_demande_tache AND compte_rendu LIKE '%".$_SESSION["mots-recherche"]."%')" : "";
}
else
{
    $filtre_recherche .= ($_SESSION["compte-rendu-recherche"] == 1) ? " OR id_demande_tache IN (SELECT id_demande_tache_fk FROM ".$TblIntervention." WHERE id_demande_tache_fk = id_demande_tache AND compte_rendu LIKE '%".$_SESSION["mots-recherche"]."%')" : "";
}

$filtre_recherche = ($filtre_recherche == " AND (") ? "" : $filtre_recherche.")";

$query = "SELECT * FROM ".$TblDemandeInter.$SQL_WhereClient." AND (id_etat_fk NOT IN (".id_etat_termine.",".id_etat_abandon.",".id_annule_interne.") OR id_etat_fk Is NULL) ".$filtre_recherche." ORDER BY id_demande_tache DESC";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
?>
<?
			WriteBoxData2Begin("TR_TachesNULL", "&nbsp;Liste des demandes d'intervention en cours (".mysql_num_rows($result).")".(isset($_SESSION['mots-recherche']) ? " - Liste filtrée" : ""), "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="01"
                id="TR_TachesNULL">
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
<?php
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
	if (!is_null($data["id_element_telecom_fk"]))
	{
		$ImgMateriel = "<img src=\"img/ico_tache_element_reseau.gif\" align=\"absmiddle\" alt=\"Matériel : Élément télécom\">&nbsp;";
		$Materiel = $ImgMateriel.GetUnicData($TblElementsTelecom, "id_element_telecom = ".$data["id_element_telecom_fk"], "libelle_element");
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
				<tr class="<?=$Class;?>"
                    onMouseOver="this.className='TDDataListOver'"
                    onMouseOut="this.className='<?=$Class;?>'"
                    style="cursor: hand;"
                    onclick="self.location.href='<?=$ShortFileName;?>?id_demande_tache=<?= $data["id_demande_tache"]; ?><?php if ($_GET['filtre'] == 'all') { ?>&filtre=all<?php } ?>'">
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
if ($_GET['filtre'] == 'all')
{
    $query = "SELECT * FROM ".$TblDemandeInter.$SQL_WhereClient." AND id_etat_fk IN (".id_etat_termine.",".id_etat_abandon.",".id_annule_interne.") ".$filtre_recherche." ORDER BY id_demande_tache DESC";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

			WriteBoxData2End();
			echo "<br>";
			WriteBoxData2Begin("TR_TachesNOTNULL", "&nbsp;Liste des interventions réalisées (".mysql_num_rows($result).")".(isset($_SESSION['mots-recherche']) ? " - Liste filtrée" : ""), "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="01"
                id="TR_TachesNOTNULL">
                <tr class="TDDataListTitre">
                    <td nowrap>N°</td>
                    <td nowrap>Demande</td>
                    <td nowrap>Matériel</td>
                    <!-- <td nowrap>Description</td> -->
                    <td nowrap>Titre</td>
                    <td nowrap>Dernière inter.</td>
                    <td nowrap>Temps</td>
                    <td nowrap>État</td>
                    <!-- <td nowrap align="center">Modif.</td> -->
                </tr>
<?
while ($data = mysql_fetch_array($result))
{
	$Materiel = "<img src=\"img/ico_tache_parc_general.gif\" align=\"absmiddle\" alt=\"Matériel : Parc général\">&nbsp;Parc général";
	if (!is_null($data["id_poste_fk"]))
	{
		//echo "<pre>";
		//print_r($data)."<br>";
		$ImgMateriel = "<img src=\"img/ico_tache_poste.gif\" align=\"absmiddle\" alt=\"Matériel : Poste\">&nbsp;";
		//echo "SELECT nom_poste FROM ".$TblPoste." WHERE id_poste = ".$data["id_poste_fk"];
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
	$date_realisation="";
	$date_realisation = GetUnicData($TblIntervention, "id_demande_tache_fk =".$data["id_demande_tache"], "Max(date_realisation)");
	//$Class = "TDDataListTacheTerminee";
	$Class = "TDDataListTacheTerminee_list";
	if ($_GET['id_demande_tache'] == $data["id_demande_tache"]){$Class = "TDDataListOver";}
?>
				<tr class="<?=$Class;?>"
                    onMouseOver="this.className='TDDataListOver'"
                    onMouseOut="this.className='<?=$Class;?>'"
                    style="cursor: hand;"
                    onclick="self.location.href='<?=$ShortFileName;?>?id_demande_tache=<?= $data["id_demande_tache"]; ?><?php if ($_GET['filtre'] == 'all') { ?>&filtre=all<?php } ?>'">
                    <td nowrap><?= $data["num_tache_client"]; ?></td>
                    <td nowrap><?= dateUStoFR($data["date_demande"]); ?></td>
                    <td nowrap><?= $Materiel; ?></td>
                    <!-- <td><?//= $data["description_tache"]; ?></td> -->
                    <td><?= $data["titre"]; ?></td>
                    <td nowrap width="5"><?= dateUStoFR($date_realisation); ?></td>
                    <td width="50" align="center"><?= substr($data["temps_total"], 0, strlen($data["temps_total"])-3) ; ?></td>
                    <!-- ne pas afficher les secondes -->
                    <td><?= $Etat; ?></td>
                    <!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_demande_tache=<?= $data["id_demande_tache"]; ?>'"></td> -->
                </tr>
<?
}
?>
			</table>
<?
}
		WriteBoxData2End();
?>
<?php
// adaptation pour le pied de page décalé par une méthode de bidouillage de Valérie
?>
<?php if ($id_demande_tache != "") { ?>
	</td></tr></table>
<?php } else { ?>
	</td>
<?php } ?>
<? include "inc/bas.php"; ?>