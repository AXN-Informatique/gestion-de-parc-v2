<?php
require_once "inc/config.php";
if (!empty($_SESSION["Log_login"])){
    
    if ($_GET["fichier_attache_a"] == 'demande'){
        $id_demande_intervention = ($_GET["id_demande_intervention"]) ? $_GET["id_demande_intervention"] : die("Aucune demande d'intervention passée en paramètre");
        $repertoire_fichier = PATH_DEMANDE_FICHIER;
        $table_file_bdd = $TblDemandeInter_file;
        $id_fk_bdd = "id_demande_tache_fk";
        $id_fk_value = $id_demande_intervention;
        $table_bdd = $TblDemandeInter;
        $id_bdd = "id_demande_tache";
        $client_sql_pattern = "SELECT id_client_fk FROM ".$table_bdd." WHERE ".$id_bdd." = %s"; // variable = id de la demande
    }elseif ($_GET["fichier_attache_a"] == 'intervention'){
        $id_intervention = ($_GET["id_intervention"]) ? $_GET["id_intervention"] : die("Aucun compte-rendu passé en paramètre");
        $repertoire_fichier = PATH_INTERVENTION_FICHIER;
        $table_file_bdd = $TblIntervention_file;
        $id_fk_bdd = "id_intervention_fk";
        $id_fk_value = $id_intervention;
        $table_bdd = $TblIntervention;
        $id_bdd = "id_intervention";
        $client_sql_pattern = "SELECT (SELECT id_client_fk FROM ".$TblDemandeInter." WHERE id_demande_tache = ".$table_bdd.".id_demande_tache_fk) as id_client_fk
            FROM ".$table_bdd." WHERE ".$id_bdd."= %s"; // variable = id du compte-rendu
    }else{
        die("Paramètres manquants");
    }
	// téléchargement du fichier
	if ($_GET["id_fichier"]) {
		$sql 	= "SELECT * FROM ".$table_file_bdd." WHERE id_fichier = '".$_GET["id_fichier"]."'";
		$result	= mysql_query($sql);
		if (mysql_num_rows($result) > 0) {
			$path_parts = pathinfo(mysql_result($result, 0, "nom_fichier"));
			$extension	= $path_parts["extension"];
            $id_parent_fk = mysql_result($result, 0, $id_fk_bdd);
            $client_sql = sprintf($client_sql_pattern, $id_parent_fk );
            $client_result = mysql_query($client_sql);
            if ((mysql_numrows($client_result)) > 0) {
                $id_client = mysql_result($client_result, 0, "id_client_fk");
            }
            unset($client_result);
            unset($client_sql);
			// gestion des droits d'accès : (client + fichier de son compte) ou profil ADM (=AXN)
			if ( $Log_id_client == $id_client  || $LogProfil == "ADM" ) {
				$fichier = $repertoire_fichier.mysql_result($result, 0, "id_fichier").".".$extension;
				if (is_file($fichier)){
					header("Content-type: application/force-download");
					header("Content-Length: ".filesize($fichier));
					header("Content-Disposition: attachment; filename=".mysql_result($result, 0, "nom_fichier"));
					readfile($fichier);
				}else{
                    die("Impossible d'accéder au fichier");
                }
			} else {
				die("Vous ne disposez pas des autorisations suffisantes.");
			}
        }
	}
}