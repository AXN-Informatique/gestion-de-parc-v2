<?
// include																																								
include "inc/config.php";

if (!empty($_SESSION["Log_login"]) && $LogProfil == "ADM"){
	// headers																																								
	header("Content-Type: application/vnd.ms-excel");
	header("pragma: Public");
	header("Expires: 0");
	header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
	header("content-disposition: attachment;filename=suivi_clients.xls");

	// requete																																								
	//CONCAT(MONTH(date_realisation),'/',YEAR(date_realisation)),
	$query	=	"
	SELECT * FROM `parc_preprod`.`logs` ORDER BY `created_at`
	";

	$result	=	mysql_query($query);

	$text = "
				<table border='1'>
					<tr>
						<td>Client ID</td>
						<td>Client désignation</td>
						<td>Utilisateur login</td>
						<td>Adresse IP</td>
						<td>Date et heure de la connexion</td>
					</tr>
			";

	$num_intervention  = "";
	while ($data = mysql_fetch_array($result)){
		$text	.=	"<tr>";
		
			$text .= "<td>". $data["client_id"] ."</td>";
			$text .= "<td>". $data["client_designation"] ."</td>";
			$text .= "<td>". $data["utilisateur_login"] ."</td>";
			$text .= "<td>". $data["adresse_ip"] ."</td>";
			$text .= "<td>". $data["created_at"] ."</td>";

		$text	.=	"</tr>";
	}

	echo $text;
}
?>