<?
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
if (phpversion() >= 5.3){
	error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
}
if (!session_id()) {
	ini_set('session.save_path', realpath(__DIR__.'/../../sessions'));
	ini_set('session.gc_probability', 1);
	session_start();
}
/*
Fonction qui permet de gérer les configurations différentes d'apache pour la variable d'environnement
	magic_quotes_gpc
	si elle est à false => on ajoute dans les $_POST la fonction addslashes
	pour que la fonction intervienne sur tuos les POST, on passe par l'instruction
		array_map qui applique une fonciton sur chaque élément d'un tableau
*/
if (get_magic_quotes_gpc() == false) {
	function addslashes_deep($value)
	{
		$value = is_array($value) ?
		array_map('addslashes_deep', $value) :
		addslashes($value);

		return $value;
	}
	$_POST = array_map('addslashes_deep', $_POST);
	//$_GET = array_map('addslashes_deep', $_GET);
	//$_COOKIE = array_map('addslashes_deep', $_COOKIE);
}
/* /magic_quotes_gpc */



$CST_retour_char 	= chr(13).chr(10);
$FileName			= $_SERVER['SCRIPT_NAME']."?".$_SERVER['QUERY_STRING'];
$ShortFileName		= $_SERVER['SCRIPT_NAME'];
define("FILE_NAME", substr ($_SERVER['PHP_SELF'], strrpos($_SERVER['PHP_SELF'], "/") +1));

include_once "fonctions.php";

if (empty($_SESSION["Log_login"])) {		// pas de session de connexion
	if (FILE_NAME != "index.php") {				// l'utilisateur n'est pas sur la de formulaire de connexion
		$querystrings = ($_SERVER["QUERY_STRING"]) ? "?".$_SERVER["QUERY_STRING"] : "";
		//redirect("index.php?page=".$ShortFileName.$querystrings);
		redirect();
	}
}

if (!isset($CST_PageTitle) || $CST_PageTitle == "") { $CST_PageTitle = "Titre par défaut";}

include "connect.php";

// Modifier ici les identifiants de connexion ADMINISTRATEUR AXN
$CST_LoginAXN		= "admaxnparc";
$CST_PasswordAXN	= "axninfoadm";
$CST_LoginAXN2		= "administrateur";
$CST_PasswordAXN2	= "admparc";
// /Modifier ici les identifiants de connexion ADMINISTRATEUR AXN

$CST_EmailAXN		= "parc@axn.fr";

//if (empty($_SESSION["Log_login"]) && $ShortFileName != "/index.php") header("location:index.php");

// Informations de connexion
if (empty($_SESSION["Log_login"]))
{
	$Log_login 			= "";
	$Log_client  		= "Non connecté";
	$Log_id_client 		= "";
}
else
{
	$LogProfil			= $_SESSION["LogProfil"];
	$Log_login			= $_SESSION["Log_login"];
	$Log_client			= $_SESSION["Log_client"];
	$Log_id_client		= $_SESSION["Log_id_client"];
	$Log_ClientADM 		= (isset($_SESSION["Log_ClientADM"])) ? $_SESSION["Log_ClientADM"] : "";
	$Log_ClientComplexe = $_SESSION["Log_ClientComplexe"];
    $role               = $_SESSION['role'];

	// constante de fin de clause SQL pour les tables spécifiques
	$SQL_AndClient 			= " AND id_client_fk = ".$Log_id_client;
	$SQL_WhereClient 		= " WHERE id_client_fk = ".$Log_id_client;

	// Gestion du droit de modification
	if ($LogProfil == "ADM")
	{
		$ClassForm 	= "";
		$ReadOnly	= "";
		$Disabled	= "";
	}
	else
	{
		$ClassForm 	= "inputReadOnly";
		$ReadOnly	= "readonly";
		$Disabled	= "disabled";
	}
	// Gestion du droit de modification
}
// /Informations de connexion

// Constantes des noms de tables
$TblListe 			= "t00_liste";
$TblClient 			= "t01_client";
$TblCLTLogiciel		= "t01_08_client_logiciel";
$TblUser 			= "t02_utilisateur";
$TblPoste 			= "t03_poste";
$TblPosteUser		= "t03_02_poste_utilisateur";
$TblPosteCarte		= "t03_05_poste_carte";
$TblPosteProto		= "t03_06_poste_protocole";
$TblPosteLogiciel	= "t03_08_poste_logiciel";
$TblPosteEcran		= "t03_09_poste_ecran";
$TblPosteImprim		= "t03_10_poste_imprimante";
$TblPostePeriph		= "t03_13_poste_peripherique";
$TblProcesseur 		= "t04_processeur";
$TblCarte 			= "t05_carte";
$TblLogiciel 		= "t08_logiciel";
$TblEcran	 		= "t09_ecran";
$TblCLTImprim	 	= "t10_imprimante";
$TblImprimModel		= "t11_imprimante_modele";
$TblService	 		= "t12_service";
$TblPeripherique	= "t13_peripherique";
$TblPosteModel		= "t14_poste_modele";
$TblElementReseau	= "t15_element_reseau";
$TblElementsTelecom	= "elements_telecom";
$TblProcedure 		= "t16_procedure";
$TblProcedure_file	= "t16_01_fichiers_joints";
$TblSite			= "t17_site";
$tblimmo			= "t18_immobilisations";
$TblObjetsCompteRendu = "t19_objets_compte_rendu";
$TblInterTache		= "t97_intervenant_tache";
$TblIntervenant		= "t98_intervenant";
$TblTache	 		= "t99_tache";
$TblCM				= "t90_contrat_maintenance";
$TblSiteCM			= "t90_17_site_cm";
$TblDemandeInter	= "t95_demande_intervention";
$TblDemandeInter_file	= "t95_01_fichiers_joints";
$TblIntervention	= "t96_intervention";
$TblIntervention_file	= "t96_01_fichiers_joints";
$TblHistoriqueSolde	= "t91_historique_solde_cm";
$TblParametres      = "parametres";
// Constantes des noms de tables

// Definition des tables comme constantes pour les utilisées dans les fonctions :
define("TblListe", "t00_liste");
define("TblClient", "t01_client");
define("TblCLTLogiciel", "t01_08_client_logiciel");
define("TblUser", "t02_utilisateur");
define("TblPoste", "t03_poste");
define("TblPosteUser", "t03_02_poste_utilisateur");
define("TblPosteCarte", "t03_05_poste_carte");
define("TblPosteProto", "t03_06_poste_protocole");
define("TblPosteLogiciel", "t03_08_poste_logiciel");
define("TblPosteEcran", "t03_09_poste_ecran");
define("TblPosteImprim", "t03_10_poste_imprimante");
define("TblPostePeriph", "t03_13_poste_peripherique");
define("TblProcesseur", "t04_processeur");
define("TblCarte", "t05_carte");
define("TblLogiciel", "t08_logiciel");
define("TblEcran", "t09_ecran");
define("TblCLTImprim", "t10_imprimante");
define("TblImprimModel", "t11_imprimante_modele");
define("TblService", "t12_service");
define("TblPeripherique", "t13_peripherique");
define("TblPosteModel", "t14_poste_modele");
define("TblElementReseau", "t15_element_reseau");
define("TblInterTache", "t97_intervenant_tache");
define("TblIntervenant", "t98_intervenant");
define("TblTache", "t99_tache");
define("TblHistoriqueSolde", "t91_historique_solde_cm");
define("TblParametres", "parametres");

define("TblProcedure", "t16_procedure");
define("TblProcedure_file", "t16_01_fichiers_joints");
define("TblDemandeInter_file", "t95_01_fichiers_joints");
define("TblIntervention_file", "t96_01_fichiers_joints");
define("tblimmo"		  , "t18_immobilisations");
// Definition des tables comme constantes pour les utilisées dans les fonctions :

//
define ("id_etat_termine" , GetUnicData($TblListe, " famille = 'Etat_tache' AND libelle = 'Terminé' ","id_liste"));//Recherche l'id de l'etat "en cours de réalisation" des fiches
define ("id_etat_abandon" , GetUnicData($TblListe, " famille = 'Etat_tache' AND libelle = 'Annulé / Refusé' ","id_liste"));//Recherche l'id de l'etat "refusé/abandonné" des fiches
define ("id_annule_interne"  , GetUnicData($TblListe, " famille = 'Etat_tache' AND libelle = 'Annulé interne' ","id_liste"));//Recherche l'id de l'etat "annulé interne" des fiches

define ("PATH_PROCEDURE_FICHIER", "_procedure_fichier/");
define ("PATH_DEMANDE_FICHIER", "_demande_intervention_fichier/");
define ("PATH_INTERVENTION_FICHIER", "_intervention_fichier/");

// Define des type d'element fk pour les immo
define("TYPE_IMMO_POSTE"		,214);
define("TYPE_IMMO_IMPRIMANTE"	,215);
define("TYPE_IMMO_RESEAU"		,216);
define("TYPE_IMMO_LOGICIEL"		,217);
define("TYPE_IMMO_TELECOM"		,218);

//define ("ID_CLIENT_HORS_CM", "39");		// local
define ("ID_CLIENT_HORS_CM", "66");			// prod
//

?>
