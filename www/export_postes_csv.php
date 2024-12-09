<?
// include																																								
include "inc/config.php";

if (!empty($_SESSION["Log_login"]) && $LogProfil == "ADM"){
	// headers																																								
	header("Content-Type: application/vnd.ms-excel");
	header("pragma: Public");
	header("Expires: 0");
	header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
	header("content-disposition: attachment;filename=export_postes.xls");

	// requete																																								
    $query = "
    SELECT 
        `poste`.`id_poste` AS `id_poste`,
        `t01_client`.`id_client` AS `id_client`,
        `t01_client`.`code_prospect` AS `code_prospect`,
        IF(`poste`.`poste_actif`, 'ACTIF', 'INACTIF') AS `poste actif`,
        IF(`t01_client`.`actif` = '1', 'CLIENT ACTIF', 'CLIENT INACTIF') AS `client actif`,
        v90.contrats_en_cours AS `Contrat(s) en cours`,
        v90.contrats_en_cours_intitule AS `Contrat(s) en cours (intitulé)`,
        v90.contrats_en_cours_min_date_debut AS `Contrat(s) en cours (date de début)`,
        v90.contrats_en_cours_max_date_fin AS `Contrat(s) en cours (date de fin)`,
        CONCAT(IF(LEFT(`t01_client`.`raison_sociale`,1) = '=', \"'\", \"\"), `t01_client`.`raison_sociale`) AS `Client`,
        `t01_client`.`code_prospect` AS `Client : prospect`,
        `t01_client`.`adresse` AS `Client : adresse`,
        `t01_client`.`cp` AS `Client : code postal`,
        `t01_client`.`ville` AS `Client : ville`,
        `t01_client`.`mail` AS `Client : mail général`,
        `poste`.`nom_poste` AS `Nom du poste`,
        `poste`.`taille_memoire` AS `taille_memoire`,
        IFNULL(`liste_type_memoire`.`libelle`, '') AS `type_memoire`,
        IFNULL(`t04_processeur`.`nom_processeur`, '') AS `processeur`,
        IFNULL(`poste`.`frequence_processeur`, '') AS `frequence_processeur`,
        IFNULL(`t04_processeur`.`compatible_windows_11`, '') AS `processeur_compatible_windows_11`,
        IFNULL(CONVERT(DATE_FORMAT(`poste`.`date_achat`, '%d/%m/%Y') USING utf8), '') AS `Date d'achat`,
        IFNULL((TO_DAYS(CURDATE()) - TO_DAYS(`poste`.`date_achat`)), '') AS `Ancienneté en jours`,
        IFNULL(REPLACE(CONVERT(FORMAT(((TO_DAYS(CURDATE()) - TO_DAYS(`poste`.`date_achat`)) / (365 / 12)), 2) USING utf8), '.', ','), '') AS `Ancienneté en mois`,
        IFNULL(REPLACE(CONVERT(FORMAT(((TO_DAYS(CURDATE()) - TO_DAYS(`poste`.`date_achat`)) / 365), 2) USING utf8), '.', ','), '') AS `Ancienneté en années`,
        IFNULL(`liste_marque`.`libelle`, '') AS `Marque`,
        IFNULL(`liste_type_poste`.`libelle`, '') AS `Type de poste`,
        IFNULL(`liste_os`.`libelle`, '') AS `Système exploitation`,
        IFNULL(`t14_poste_modele`.`modele_poste`, '') AS `Modèle`,
        IFNULL(`poste`.`num_serie`, '') AS `N° série`,
        IFNULL(`t17_site`.`nom_site`, '') AS `Site`,
        IFNULL(`t12_service`.`nom_service`, '') AS `Service`,
        IFNULL(`poste`.`duree_garantie`, '') AS `Garantie`
    FROM `t03_poste` `poste`
        LEFT JOIN `t01_client` ON `t01_client`.`id_client` = `poste`.`id_client_fk`
        LEFT JOIN `t17_site` ON `t17_site`.`id_site` = `poste`.`id_site_fk`
        LEFT JOIN `t12_service` ON `t12_service`.`id_service` = `poste`.`id_service_fk`
        LEFT JOIN `t04_processeur` ON `t04_processeur`.`id_processeur` = `poste`.`id_processeur_fk`
        LEFT JOIN `t14_poste_modele` ON `t14_poste_modele`.`id_poste_modele` = `poste`.`id_poste_modele_fk`
        LEFT JOIN `t00_liste` `liste_marque` ON `liste_marque`.`id_liste` = `t14_poste_modele`.`id_marque_fk`
        LEFT JOIN `t00_liste` `liste_type_poste` ON `liste_type_poste`.`id_liste` = `t14_poste_modele`.`id_type_poste_fk`
        LEFT JOIN `t00_liste` `liste_os` ON `liste_os`.`id_liste` = `poste`.`id_os_fk`
        LEFT JOIN `t00_liste` `liste_type_memoire` ON `liste_type_memoire`.`id_liste` = `poste`.`id_type_memoire_fk`
        LEFT JOIN v90_client_contrats_en_cours v90 ON v90.client_id = `t01_client`.id_client
    ORDER BY `t01_client`.`raison_sociale`, `poste`.`date_achat`
";

	$result	=	mysql_query($query);

	$text = "
				<table border='1'>
					<tr>
						<td>Poste ID</td>
						<td>Actif</td>
						<td>Client</td>
						<td>Code prospect</td>
						<td>Nom du poste</td>
						<td>Date d'achat</td>
						<td>Ancienneté en jours</td>
						<td>Ancienneté en mois</td>
						<td>Ancienneté en années</td>
						<td>Marque</td>
						<td>Type de poste</td>
						<td>Système d'exploitation</td>
						<td>Modèle</td>
						<td>N° série</td>
						<td>Mémoire Go</td>
						<td>Mémoire</td>
						<td>Processeur</td>
						<td>Processeur Mhz</td>
						<td>Processeur OK pour W11 ?</td>
						<td>Site</td>
						<td>Service</td>
						<td>Garantie</td>
					</tr>
			";

	$num_intervention  = "";
	while ($data = mysql_fetch_array($result)){

		$text	.=	"<tr>";

			$text .= "<td>". $data["id_poste"] ."</td>";
			$text .= "<td>". $data["actif"] ."</td>";
			$text .= "<td>". $data["Client"] ."</td>";
			$text .= "<td>". $data["code_prospect"] ."</td>";
			$text .= "<td>". $data["Nom du poste"] ."</td>";
			$text .= "<td>". $data["Date d'achat"] ."</td>";
			$text .= "<td>". $data["Ancienneté en jours"] ."</td>";
			$text .= "<td>". $data["Ancienneté en mois"] ."</td>";
			$text .= "<td>". $data["Ancienneté en années"] ."</td>";
			$text .= "<td>". $data["Marque"] ."</td>";
			$text .= "<td>". $data["Type de poste"] ."</td>";
			$text .= "<td>". $data["Système exploitation"] ."</td>";
			$text .= "<td>". $data["Modèle"] ."</td>";
			$text .= "<td>". $data["N° série"] ."</td>";
			$text .= "<td>". $data["taille_memoire"] ."</td>";
			$text .= "<td>". $data["type_memoire"] ."</td>";
			$text .= "<td>". $data["processeur"] ."</td>";
			$text .= "<td>". $data["frequence_processeur"] ."</td>";
			$text .= "<td>". $data["processeur_compatible_windows_11"] ."</td>";
			$text .= "<td>". $data["Site"] ."</td>";
			$text .= "<td>". $data["Service"] ."</td>";
			$text .= "<td>". $data["Garantie"] ."</td>";

		$text	.=	"</tr>";
	}

	echo $text;
}
?>