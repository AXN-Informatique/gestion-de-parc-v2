<?
// include																																								
include "inc/config.php";

if (!empty($_SESSION["Log_login"]) && $LogProfil == "ADM"){
	// headers																																								
	header("Content-Type: application/vnd.ms-excel");
	header("pragma: Public");
	header("Expires: 0");
	header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
	header("content-disposition: attachment;filename=suivi_cm.xls");

	// requete																																								
	$query	=	"
				SELECT
						id_cm,
						num_cm,
						raison_sociale,
						date_format(date_debut,'%d/%m/%Y') as date_debut,
						date_format(date_fin,'%d/%m/%Y') as date_fin,
						quantite,
				      	prix,
						tb_periodicite.libelle as periodicite,
						tb_paiement.libelle as paiement
				
				FROM
				                t90_contrat_maintenance
				      LEFT JOIN t01_client 						ON id_client = id_client_fk
					  LEFT JOIN t00_liste as tb_periodicite 	ON tb_periodicite.id_liste = periodicite
					  LEFT JOIN t00_liste as tb_paiement 		ON tb_paiement.id_liste = paiement
				
				WHERE
					id_cm <> 1
				";
/*
				SEC_TO_TIME(
							                    (
							                      TIME_TO_SEC(quantite)*
							                      (PERIOD_DIFF(
							                                    date_format(NOW(),'%Y%m'),
							                                    date_format(if (date_debut > '2007-08-01',date_debut,'2007-08-01'),'%Y%m')
							                                 )+1)
							                    )
							                    +(TIME_TO_SEC(solde_initial))
							                    -(sum(TIME_TO_SEC(temps_intervention)))
							                 )
							                  as solde_sans_excedent,
				
				LEFT JOIN t96_intervention ON t90_contrat_maintenance.id_cm = id_cm_fk
							
							WHERE
							      date_realisation BETWEEN '2007-08-01' AND NOW()
*/
	$result	=	mysql_query($query);

	$text = "
				<table border='1'>
					<tr>
						<td style='background:#b3c6d1;'>Num CM</td>
						<td style='background:#b3c6d1;'>Raison sociale</td>
						<td style='background:#b3c6d1;'>Date début</td>
						<td style='background:#b3c6d1;'>Date fin</td>
						<td style='background:#b3c6d1;'>Quantité (en h)</td>
						<td style='background:#b3c6d1;'>Quantité formatée</td>
						<td style='background:#b3c6d1;'>Prix</td>
						<td style='background:#b3c6d1;'>Montant mensuel</td>
						<td style='background:#b3c6d1;'>Périodicité</td>
						<td style='background:#b3c6d1;'>Mode de paiement</td>
						<td style='background:#b3c6d1;'>Solde actuel</td>
						<td style='background:#b3c6d1;'>Terminé</td>
					</tr>
			";

	$num_intervention  	= "";
	$compteur 			= 2;
	while ($data = mysql_fetch_array($result)){
		// Somme solde																																	
		$query 		= "SELECT 
								SEC_TO_TIME(
												(
							                    	TIME_TO_SEC(quantite)*
							                      	(PERIOD_DIFF(
							                                    date_format(if (date_fin < NOW(),date_fin,NOW()),'%Y%m'),
							                                    date_format(if (date_debut > '2007-08-01',if(date_debut < NOW(),date_debut,NOW()),'2007-08-01'),'%Y%m')
							                                 )+if(date_debut < NOW(),1,0))
							                    )
							                    +(TIME_TO_SEC(solde_initial))
							                 )
						FROM
								t90_contrat_maintenance 
						
						WHERE
								id_cm = ".$data["id_cm"]."
					";
		$result2 	= mysql_query ($query);
		$solde	 	= mysql_fetch_array($result2);
		$solde		= ($solde[0]) ? $solde[0] : "00:00:00" ;
		// Somme solde																																	
		
		// Somme intervention																															
		$query 		= "SELECT 
								SEC_TO_TIME(TIME_TO_SEC('".$solde."')-(if (sum(TIME_TO_SEC(temps_intervention)) is null,'00:00:00',sum(TIME_TO_SEC(temps_intervention)))))
						FROM
										t90_contrat_maintenance 
								LEFT JOIN t96_intervention ON t90_contrat_maintenance.id_cm = id_cm_fk
						
						WHERE
						      	date_realisation BETWEEN '2007-08-01' AND NOW()
								AND id_cm_fk = ".$data["id_cm"]."
					";
		$result2 	= mysql_query ($query);
		$inter	 	= mysql_fetch_array($result2);
		$inter		= ($inter[0]) ? $inter[0] : "00:00:00" ;
		// Somme intervention																															
		
		// Somme excedent																																
		$query 		=	"SELECT SEC_TO_TIME(TIME_TO_SEC('".$inter."')+if(sum(TIME_TO_SEC(excedent_facture)) is null,'00:00:00',sum(TIME_TO_SEC(excedent_facture)))) FROM t91_historique_solde_cm WHERE id_cm_fk = ".$data["id_cm"]." AND valide_excedent='1'";
		$result2 	= mysql_query ($query);
		$excedent 	= mysql_fetch_array($result2);
		$excedent	= ($excedent[0]) ? $excedent[0] : "00:00:00" ;
		// Somme excedent																																
		
		$text	.=	"<tr>";
			$text	.=	"<td>".	$data["num_cm"]												."</td>";
			$text	.=	"<td>".	$data["raison_sociale"]										."</td>";
			$text	.=	"<td>".	$data["date_debut"]											."</td>";
			$text	.=	"<td>".	$data["date_fin"]											."</td>";
			$text	.=	"<td>".	$data["quantite"]											."</td>";
			$text	.=	'<td>=SI(AUJOURDHUI()<D'.$compteur.';E'.$compteur.'*24;0)</td>';
			$text	.=	"<td>".	str_replace('.',',',$data["prix"])							."</td>";
			$text	.=	'<td>=SI(AUJOURDHUI()<D'.$compteur.';F'.$compteur.'*G'.$compteur.';0)</td>';
			$text	.=	"<td>".	$data["periodicite"]										."</td>";
			$text	.=	"<td>".	$data["paiement"]											."</td>";
			$text	.=	"<td>".	$excedent													."</td>";
			$text	.=	'<td>=SI(AUJOURDHUI()<D'.$compteur.';"";"Terminé")</td>';
		$text	.=	"</tr>";
		$compteur ++;
	}
	
	$text .= "</table>";

	echo $text;
}
?>