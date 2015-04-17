<?php
require_once "inc/config.php";
if (!empty($_SESSION["Log_login"])){
	// téléchargement du fichier
	if ($_GET["id_fichier"]) {
		$sql 	= "SELECT * FROM ".$TblProcedure_file." WHERE id_fichier = '".$_GET["id_fichier"]."'";
		$result	= mysql_query($sql);
		if (mysql_num_rows($result) > 0) {
			$path_parts = pathinfo(mysql_result($result, 0, "nom_fichier"));
			$extension	= $path_parts["extension"];
            $id_procedure = mysql_result($result, 0, "id_procedure_fk");
            $procedure_sql = "SELECT visible_client, id_client_fk FROM ".$TblProcedure." WHERE id_procedure = '".$id_procedure."'";
            $procedure_result = mysql_query($procedure_sql);
            if ((mysql_numrows($procedure_result)) > 0) {
                $visible_client = mysql_result($procedure_result, 0, "visible_client");
                $id_client = mysql_result($procedure_result, 0, "id_client_fk");                
            }
            unset($procedure_result);
            unset($procedure_sql);
			// gestion des droits d'accès : (client + procédure de son compte + procédure visible du client) ou profil ADM (=AXN)
			if ( ( $visible_client == '1' && $Log_id_client == $id_client ) || $LogProfil == "ADM" ) {
				$fichier = PATH_PROCEDURE_FICHIER.mysql_result($result, 0, "id_fichier").".".$extension;
				if (is_file($fichier)){
					header("Content-type: application/force-download");
					header("Content-Length: ".filesize($fichier));
					header("Content-Disposition: attachment; filename=".mysql_result($result, 0, "nom_fichier"));
					readfile($fichier);
				}
			} else {
				die("Vous ne disposez pas des autorisations suffisantes.");
			}
		}
	}
}