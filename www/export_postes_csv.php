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
	//CONCAT(MONTH(date_realisation),'/',YEAR(date_realisation)),
	$query	=	"
		SELECT 
		    `poste`.`id_poste` AS `id_poste`
		    , IF(`poste`.`poste_actif`, 'ACTIF', 'INACTIF') AS `actif`
		    , `t01_client`.`raison_sociale` AS `Client`
		    ,`poste`.`nom_poste` AS `Nom du poste`
		    ,IFNULL(convert(date_format(`poste`.`date_achat`,_utf8'%d/%m/%Y') using utf8),_utf8'') AS `Date d'achat`
		    ,IFNULL((to_days(curdate()) - to_days(`poste`.`date_achat`)),_utf8'') AS `Ancienneté en jours`
		    ,IFNULL(replace(convert(format(((to_days(curdate()) - to_days(`poste`.`date_achat`)) / (365 / 12)),2) using utf8),_utf8'.',_utf8','),_utf8'') AS `Ancienneté en mois`
		    ,IFNULL(replace(convert(format(((to_days(curdate()) - to_days(`poste`.`date_achat`)) / 365),2) using utf8),_utf8'.',_utf8','),_utf8'') AS `Ancienneté en années`
		    ,IFNULL(`liste_marque`.`libelle`,_latin1'') AS `Marque`
		    ,IFNULL(`liste_type_poste`.`libelle`,_latin1'') AS `Type de poste`
		    ,IFNULL(`liste_os`.`libelle`,_latin1'') AS `Système exploitation`
		    ,IFNULL(`t14_poste_modele`.`modele_poste`,_latin1'') AS `Modèle`
		    ,IFNULL(`poste`.`num_serie`,_latin1'') AS `N° série`
		    ,IFNULL(`t17_site`.`nom_site`,_latin1'') AS `Site`
		    ,IFNULL(`t12_service`.`nom_service`,_latin1'') AS `Service`
		    ,IFNULL(`poste`.`duree_garantie`,_utf8'') AS `Garantie` 
		    
		FROM `t03_poste` `poste` 
		    LEFT JOIN `t01_client` ON `t01_client`.`id_client` = `poste`.`id_client_fk`
		    LEFT JOIN `t17_site` ON `t17_site`.`id_site` = `poste`.`id_site_fk`
		    LEFT JOIN `t12_service` ON `t12_service`.`id_service` = `poste`.`id_service_fk`
		    LEFT JOIN `t14_poste_modele` ON `t14_poste_modele`.`id_poste_modele` = `poste`.`id_poste_modele_fk`
		    LEFT JOIN `t00_liste` `liste_marque` ON `liste_marque`.`id_liste` = `t14_poste_modele`.`id_marque_fk`
		    LEFT JOIN `t00_liste` `liste_type_poste` ON `liste_type_poste`.`id_liste` = `t14_poste_modele`.`id_type_poste_fk` 
		    LEFT JOIN `t00_liste` liste_os  ON `liste_os`.`id_liste` = `poste`.`id_os_fk`
		ORDER BY `t01_client`.`raison_sociale`,`poste`.`date_achat`
	";

	$result	=	mysql_query($query);

	$text = "
				<table border='1'>
					<tr>
						<td>Poste ID</td>
						<td>Actif</td>
						<td>Client</td>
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
			$text .= "<td>". $data["Site"] ."</td>";
			$text .= "<td>". $data["Service"] ."</td>";
			$text .= "<td>". $data["Garantie"] ."</td>";

		$text	.=	"</tr>";
	}

	echo $text;
}
?>