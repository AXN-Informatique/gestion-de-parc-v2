<?php
// include
include "inc/config.php";

header("Expires: 0");
header("Cache-control: private");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("Content-Description: File Transfer");
header("Content-Type: application/vnd.ms-excel");
header("pragma: Public");
header("Content-disposition: attachment; filename=export_csv_poste.csv");

$csv = "Actif;Date d'achat;Nom du poste;Modèle;Type;Service;Nb tâches;Temps global des interventions;N° série;Durée de la garantie;Nom Processeur;Processeur;DD;RAM;OS;Logiciels installés;Imprimantes;Site client;Utilisateurs;Détails\n";
// construction de chaque ligne
$result = mysql_query ($_POST["query"]);
while($data = mysql_fetch_array($result)){
	$os				= 	$data["id_os_fk"] 				? 	GetUnicData($TblListe, "id_liste=".$data["id_os_fk"],'libelle') 	: "";
	$nom_processeur =   $data["id_processeur_fk"]       ?   GetUnicData($TblProcesseur, "id_processeur=".$data["id_processeur_fk"],'nom_processeur') 	: "";
	$site_client    =   $data["id_site_fk"]             ?   GetUnicData($TblSite, "id_site=".$data["id_site_fk"],'nom_site') 	: "";
	$duree_garantie =   $data["duree_garantie"]         ?   $data["duree_garantie"]." an(s)"                                    : "";
	$processeur 	= 	$data["frequence_processeur"] 	? 	$data["frequence_processeur"]." Mhz"								: "";
	$dd				=	$data["taille_disque_dur"]		?	$data["taille_disque_dur"]." Go"									: "";
	$memoire		=	$data["taille_memoire"]			?	$data["taille_memoire"]." Mo"										: "";
	$temps_global	=	getunicdata($TblDemandeInter,'id_poste_fk = '.$data["id_poste"],'SEC_TO_TIME(SUM(TIME_TO_SEC(temps_total)))');
	$temps_global	=	str_replace(":","h",substr($temps_global,0,strlen($temps_global)-3));
	// liste des logiciels pour chaque poste
	$query_logiciel = 	"SELECT nom_logiciel
						FROM ".$TblCLTLogiciel." RIGHT JOIN ".$TblPosteLogiciel." ON id_client_logiciel_fk = id_client_logiciel
						AND id_poste_fk = ".$data["id_poste"]." LEFT JOIN ".$TblLogiciel." ON id_logiciel = id_logiciel_fk
						LEFT JOIN ".$TblListe." ON id_liste = id_editeur_fk ".$SQL_WhereClient." ORDER BY libelle";
						
	$result_logiciel = mysql_query($query_logiciel);
	$logiciels = "";
	while($data_logiciel = mysql_fetch_array($result_logiciel)){
		$logiciels .= $data_logiciel["nom_logiciel"]." | ";
	}
	$logiciels = substr($logiciels,0,strlen($logiciels)-2);

	// liste des imprimantes pour chaque poste
	$query_imprimante = 	"SELECT nom_imprimante
						FROM ".$TblCLTImprim." INNER JOIN ".$TblPosteImprim." ON id_imprimante_fk = id_imprimante
						AND id_poste_fk = ".$data["id_poste"].$SQL_WhereClient." ORDER BY nom_imprimante";
	$result_imprimante = mysql_query($query_imprimante);
	$imprimantes = "";
	while($data_imprimante = mysql_fetch_array($result_imprimante)){
		if ($imprimantes != "") $imprimantes .= ' | ';
		$imprimantes .= $data_imprimante["nom_imprimante"];
	}

	// liste des utilisateurs pour chaque poste
	$query_utilisateur = 	"SELECT CONCAT(  IF( ISNULL(prenom), '', CONCAT(prenom, ' ') ), nom  ) as nom_utilisateur
						FROM ".$TblUser." INNER JOIN ".$TblPosteUser." ON id_utilisateur_fk = id_utilisateur
						AND id_poste_fk = ".$data["id_poste"].$SQL_WhereClient." ORDER BY nom, prenom";
	$result_utilisateur = mysql_query($query_utilisateur);
	$utilisateurs = "";
	while($data_utilisateur = mysql_fetch_array($result_utilisateur)){
		if ($utilisateurs != "") $utilisateurs .= ' | ';
		$utilisateurs .= $data_utilisateur["nom_utilisateur"];
	}

	$csv .= $data["poste_actif"].";".$data["date_achat"].";".$data["nom_poste"].";".$data["marque"].";".$data["type"]
		.";".$data["nom_service"].";".GetRecordCount($TblDemandeInter, "id_poste_fk = ".$data["id_poste"]).";".$temps_global
		.";".$data["num_serie"].";".$duree_garantie.";".$nom_processeur.";".$processeur.";".$dd.";".$memoire.";".$os.";".$logiciels
		.";".$imprimantes.";".$site_client.";".$utilisateurs.';'.'"' .decrypt($data["details"]). '"'.";"
		."\n";
}
print($csv);
exit;
