<?php
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
// header('Content-Type: text/html; charset=UTF-8');

include_once('inc/config.php');
include_once('inc/fonctions_calcul_synthese.php');

$action = isset($_GET["action"]) ? $_GET["action"] : "" ;

switch ($action) {

	case 'calcul_donnees_synthese' :
	    $tmp = calcul_synthese_contrat($_GET['id_cm'], $_GET['date_debut'], $_GET['duree'], $_GET['date_fin'], explode(':', $_GET['solde_initial']), explode(':', $_GET['quantite']), $_GET['plafonner'], explode(':', $_GET['plafond']));
	    // Encode en UTF-8 pour utiliser le json
	    $tmp = ArrayMapRecursive('utf8_encode', $tmp);
	    echo json_encode($tmp);
	    break;
	default:
	    break;
}