<?
// include																																								
include "inc/config.php";

if (!empty($_SESSION["Log_login"]) && $LogProfil == "ADM"){
	// headers																																								
	header("Content-Type: application/vnd.ms-excel");
	header("pragma: Public");
	header("Expires: 0");
	header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
	header("content-disposition: attachment;filename=export_heure.xls");

	// requete																																								
	//CONCAT(MONTH(date_realisation),'/',YEAR(date_realisation)),
	$query	=	"
				SELECT
					DATE_FORMAT(date_realisation, '%d/%m/%Y') 	as date_inter,
				    DATE_FORMAT(date_realisation, '%m-%Y') 		as mois_inter,
				    num_cm,
				    CONCAT(num_tache_client,'-',num_intervention_demande) as num_intervention,
				    raison_sociale,
				    CONCAT(nom,' ',prenom) as nom_prenom,
                    temps_intervention_site as temps_site,
                    temps_intervention_bureau as temps_bureau,
				    SEC_TO_TIME((TIME_TO_SEC(temps_intervention_bureau)+TIME_TO_SEC(temps_intervention_site))) AS temps_total,
					temps_trajet as trajet,
					id_cm
				
				FROM
				               t96_intervention
				    INNER JOIN t95_demande_intervention  ON id_demande_tache = id_demande_tache_fk
				    INNER JOIN t01_client                ON id_client = t95_demande_intervention.id_client_fk
				    INNER JOIN t97_intervenant_tache     ON id_intervention_fk = id_intervention
				    INNER JOIN t98_intervenant           ON id_intervenant_fk = id_intervenant
				    LEFT JOIN  t90_contrat_maintenance   ON id_cm_fk = id_cm
				
				ORDER BY
				    raison_sociale,
					num_cm,
					num_intervention,
				    date_realisation
				";
	$result	=	mysql_query($query);

	$text = "
				<table border='1'>
					<tr>
						<td>Date intervention</td>
						<td>Mois intervention</td>
						<td>N° Contrat</td>
						<td>N° d'intervention</td>
						<td>Client</td>
						<td>Intervenant</td>
						<td>temps site</td>
						<td>temps bureau</td>
						<td>temps trajet</td>
						<td>temps</td>
					</tr>
			";

	$num_intervention  = "";
	while ($data = mysql_fetch_array($result)){
		$text	.=	"<tr>";
		
			$text	.=	"<td>".		$data["date_inter"]			."</td>";
			$text	.=	"<td>".		$data["mois_inter"]			."</td>";
			$text	.=	"<td>".		$data["num_cm"]				."</td>";
			$text	.=	"<td>N° ".	$data["num_intervention"]	."</td>";
			$text	.=	"<td>".		$data["raison_sociale"]		."</td>";
			$text	.=	"<td>".		$data["nom_prenom"]			."</td>";
			$text	.=	"<td>".		$data["temps_site"]		    ."</td>";
			$text	.=	"<td>".		$data["temps_bureau"]		."</td>";
			$text	.=	"<td>".		$data["trajet"]		        ."</td>";
			$text	.=	"<td>".		$data["temps_total"]		."</td>";

			if ($data["trajet"]<>"00:00:00" && $num_intervention  <> $data["num_intervention"]){
				$num_intervention  = $data["num_intervention"];
				
				// insere une ligne temps trajet s'il y a
				$text	.=	"<tr>";
					$text	.=	"<td>".		$data["date_inter"]			."</td>";
					$text	.=	"<td>".		$data["mois_inter"]			."</td>";
					$text	.=	"<td>".		$data["num_cm"]				."</td>";
					$text	.=	"<td>N° ".	$data["num_intervention"]	."</td>";
					$text	.=	"<td>".		$data["raison_sociale"]		."</td>";
					$text	.=	"<td>		Trajet						  </td>";
					$text	.=	"<td></td>";
					$text	.=	"<td></td>";
					$text	.=	"<td></td>";
					$text	.=	"<td> ".	$data["trajet"]				."</td>";
				$text	.=	"</tr>";
			}
		$text	.=	"</tr>";
	}

	echo $text;
}
?>