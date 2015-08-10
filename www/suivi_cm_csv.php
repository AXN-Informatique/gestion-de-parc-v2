<?php

include "inc/config.php";
include_once("inc/fonctions_calcul_synthese.php");

if (!empty($_SESSION["Log_login"]) && $LogProfil == "ADM")
{   // headers																																								
    header("Content-Type: application/vnd.ms-excel");
    header("pragma: Public");
    header("Expires: 0");
    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
    header("content-disposition: attachment;filename=suivi_cm.xls");
    
    $mois = explode('/', $_GET['mois']);
    $mois_liste = $mois[0];
    $annee_liste = $mois[1];
    $annee_mois = $mois[1].$mois[0];
    $solde_au = date("d", mktime(0,0,0, $mois_liste+1, 0, $annee_liste))."/".$mois_liste."/".$annee_liste;
    $elements_facturation_au = date("d/m/Y", mktime(0,0,0, $mois_liste+1, 1, $annee_liste));
    
    
    // requete																																							
    $query	=	"
    			SELECT
    					id_cm,
    					num_cm,
    					raison_sociale,
    					date_format(date_debut,'%d/%m/%Y') as date_debut,
                        duree,
    					date_format(date_fin,'%d/%m/%Y') as date_fin,
    					quantite,
                        solde_initial,
                        plafonner,
                        plafond,
    			      	prix,
                        prix_hors_forfait,
                        excedent_autorise,
    					tb_periodicite.libelle as periodicite,
    					tb_paiement.libelle as paiement
                        
   				
   				FROM
   				      t90_contrat_maintenance
   				      LEFT JOIN t01_client 						                ON id_client = id_client_fk
   					  LEFT JOIN t00_liste as tb_periodicite 	                ON tb_periodicite.id_liste = periodicite
   					  LEFT JOIN t00_liste as tb_paiement 		                ON tb_paiement.id_liste = paiement
                      
    				
    			WHERE
    				date_fin >= '".$annee_liste."-".$mois_liste."-01'";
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
    $result	= mysql_query($query);
    
    $compteur  = 4;
    $nb_result = mysql_num_rows($result);
    
    $num_intervention  	= "";
    
    /*$date_limite_calcul    = strtotime('-1 day '.date('Y').'-'.date('m').'-01'); // au dernier jour du mois précédent
    $dernier_jour_mois_us  = date("Y-m-d", $date_limite_calcul);*/
   
    $text = "
    			<table border='1'>
                    <tr>
    			        <td colspan='2' style='text-align:center;'>Liste CM AXN</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td style='text-align:center;'>TOTAUX</td>
                        <td style='text-align:right;'>=SOMME(G4:G".($compteur+$nb_result-1).")</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td style='text-align:right;'>=SOMME(O".$compteur.":O".($compteur+$nb_result-1).")</td>
                        <td style='text-align:right;'>=SOMME(P".$compteur.":P".($compteur+$nb_result-1).")</td>
                        <td style='text-align:right;'>=SOMME(Q".$compteur.":Q".($compteur+$nb_result-1).")</td>
                        <td style='text-align:right;'>=SOMME(R".$compteur.":R".($compteur+$nb_result-1).")</td>
    			    </tr>
                    <tr>
    			        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td colspan='4' style='text-align:center;'>Eléments de facturation au ".$elements_facturation_au."</td>
                        <td colspan='3' style='text-align:center;'>Solde au ".$solde_au."</td>
                        <td></td>
                        <td colspan='4' style='text-align:center;'>Analyse des heures en décimales</td>
    			    </tr>
    				<tr>
    					<td style='background:#b3c6d1;text-align:center;'>CM</td>
    					<td style='background:#b3c6d1;text-align:center;'>Raison sociale</td>
    					<td style='background:#b3c6d1;text-align:center;'>Date début</td>
    					<td style='background:#b3c6d1;text-align:center;'>Date fin</td>
    					<td style='background:#b3c6d1;text-align:center;'>Quantité / forfait (en h)</td>
    					<td style='background:#b3c6d1;text-align:center;'>Prix</td>
    					<td style='background:#b3c6d1;text-align:center;'>Montant mensuel</td>
    			        <td style='background:#b3c6d1;text-align:center;'>Echéance ce mois ?</td>
    					<td style='background:#b3c6d1;text-align:center;'>Périodicité</td>
    					<td style='background:#b3c6d1;text-align:center;'>Mode de paiement</td>
   						<td style='background:#b3c6d1;text-align:center;'>A reporter</td>
    			        <td style='background:#b3c6d1;text-align:center;'>Taux horaire hors forfait</td>
    			        <td style='background:#b3c6d1;text-align:center;'>Excédent dépassé</td>
    			        <td style='background:#b3c6d1;text-align:center;'>A renouveler</td>
    			        <td style='background:#b3c6d1;text-align:center;'>Quantité / Forfait</td>
    			        <td style='background:#b3c6d1;text-align:center;'>A reporter</td>
    			        <td style='background:#b3c6d1;text-align:center;'>Surplus horaire</td>
    			        <td style='background:#b3c6d1;text-align:center;'>Surplus valorisé</td>
    				</tr>
    		";
    
    while ($data = mysql_fetch_array($result)){
        $data["quantite"];
        $solde_initial_h = strtok($data["solde_initial"],":");
        $solde_initial_m = strtok(":");
        $quantite_h = strtok($data["quantite"],":");
        $quantite_m = strtok(":");
        $plafond_h = strtok($data["plafond"],":");
        $plafond_m = strtok(":");
        
        $resultat_synthese = calcul_synthese_contrat($data["id_cm"], dateFRtoUS($data["date_debut"]), $data["duree"], dateFRtoUS($data["date_fin"]), array($solde_initial_h, $solde_initial_m), array($quantite_h, $quantite_m), $data["plafonner"], array($plafond_h, $plafond_m));
    	// Somme solde																																	
    	/*$query 		= "SELECT 
    						SEC_TO_TIME(
    							(
    						    	TIME_TO_SEC(quantite)
    						    	*
    						        (
    						        	PERIOD_DIFF(
        						         	date_format(if (date_fin < '".$dernier_jour_mois_us."',date_fin,'".$dernier_jour_mois_us."'),'%Y%m'),
        						         	date_format(if (date_debut > '2007-08-01',if(date_debut < '".$dernier_jour_mois_us."',date_debut,'".$dernier_jour_mois_us."'),'2007-08-01'),'%Y%m')
    						         	)
    						         	+
    						         	if(date_debut < '".$dernier_jour_mois_us."',1,0))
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
    	$sql_solde = "SEC_TO_TIME(TIME_TO_SEC('".$solde."')-(if (sum(TIME_TO_SEC(temps_intervention)) is null,'00:00:00',sum(TIME_TO_SEC(temps_intervention)))))";
    	$query 		= "SELECT 
   							".$sql_solde."
    				  FROM
    					   t90_contrat_maintenance 
    		      	  LEFT JOIN t96_intervention ON t90_contrat_maintenance.id_cm = id_cm_fk
    				  WHERE
    				    	date_realisation BETWEEN '2007-08-01' AND '".$dernier_jour_mois_us."'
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
    	$excedent	= ($excedent[0]) ? $excedent[0] : "00:00:00" ;*/
    	// Somme excedent																																
    
    	/*
    	 * MYSQL en ligne (problème non apparent en local) 
    	 * la fonction TIME_TO_SEC retourne au maximum la valeur 3020399 soit SEC_TO_TIME retourne 838:59:59
    	 * Dans le cas du calcul du solde qui est le cumul des heures acquises tous les mois (cas CM à 25h depuis 24 mois = 25*30 avec un solde de début de contrat à 130h ==> 880 h
   		 * Le solde peut être amener à atteindre plus de 838:59:59
    	 * Donc :
    	 */
    	
    	/*$solde_numerique = (int)str_replace(":", "", $solde);
   		if ($solde_numerique >= 8385959){
   		    $excedent = "/!\Calcul impossible.";
    	}*/
        $temp_d = explode('/', $data["date_debut"]);
        $jour_d = $temp_d[0];
        $mois_d = $temp_d[1];
        $annee_d = $temp_d[2];
        $mois_facturation = $mois_liste+1;
        
        $temp = explode('/', $data["date_fin"]);
        $jour = $temp[0];
        $mois = $temp[1];
        $annee = $temp[2];
        
        switch($data["periodicite"])
        {
        	case 'Mensuel':
        	    $echeance_ce_mois = 'X';
        	    break;
        	case 'Trimestriel':
        	    $echeance_ce_mois = ((($mois_facturation - $mois_d) % 3) == 0) ? 'X' : '';
        	    break;
        	case 'Semestriel':
        	    $echeance_ce_mois = ((($mois_facturation - $mois_d) % 6) == 0) ? 'X' : '';
        	    break;
        	case 'Annuel':
        	    $echeance_ce_mois = ((($mois_facturation - $mois_d) % 12) == 0) ? 'X' : '';
        	    break;
        	default:
        	    $echeance_ce_mois = '';
        	    break;
        }
        
        // Le contrat n'a pas début au mois voulu mais débute le premier du mois suivant
        // On affiche dans "à reporter" le solde de début de contrat
        if ($elements_facturation_au == $data["date_debut"])
        {
            $resultat_synthese[$annee_mois]['a_reporter']['a_reporter_h'] = $solde_initial_h;
            $resultat_synthese[$annee_mois]['a_reporter']['a_reporter_m'] = $solde_initial_m;
        }
    		
   		$text	.=	"<tr>";
    	$text	.=	"<td style='text-align:center;'>".	$data["num_cm"]												."</td>";
    	$text	.=	"<td style='text-align:left;'>".	$data["raison_sociale"]										."</td>";
    	$text	.=	"<td style='text-align:center;'>".	$data["date_debut"]											."</td>";
    	$text	.=	"<td style='text-align:center;'>".	$data["date_fin"]											."</td>";
    	$text	.=	"<td style='text-align:right;'>".	$data["quantite"]											."</td>";
    	$text	.=	"<td style='text-align:right;'>".	str_replace('.',',',$data["prix"])							."</td>";
    	$text   .=  "<td style='text-align:right;'>".(($mois == $mois_liste && $annee == $annee_liste) ? "0" : "=E".$compteur."*24*F".$compteur)."</td>";
    	$text   .=  "<td style='text-align:center;'>".(($mois == $mois_liste && $annee == $annee_liste) ? "" : $echeance_ce_mois)."</td>";
    	$text	.=	"<td style='text-align:left;'>".(($mois == $mois_liste && $annee == $annee_liste) ? "" : $data["periodicite"])."</td>";
    	$text	.=	"<td style='text-align:left;'>".(($mois == $mois_liste && $annee == $annee_liste) ? "" : $data["paiement"])."</td>";
    	$text	.=	"<td style='text-align:right;'>". $resultat_synthese[$annee_mois]['a_reporter']['a_reporter_h'].":".$resultat_synthese[$annee_mois]['a_reporter']['a_reporter_m'].":00</td>";
    	$text	.=	"<td style='text-align:right;'>".	$data["prix_hors_forfait"]							    	."</td>";
    	$text	.=	"<td style='text-align:center;'>=SI(P".$compteur."<-SI(GAUCHE(\"".$data["excedent_autorise"]."\";1)=\"-\";-1*DROITE(\"".$data["excedent_autorise"]."\";8);\"".$data["excedent_autorise"]."\")*24;\"X\";\"\")</td>";
    	$text	.=	"<td style='text-align:center;'>=SI(D".$compteur." <= DATE(ANNEE(\"".$solde_au."\");MOIS(\"".$solde_au."\")+3;0);\"X\";\"\")</td>";
    	$text	.=	"<td style='text-align:right;'>".(($mois == $mois_liste && $annee == $annee_liste) ? "0" : "=SI(GAUCHE(E".$compteur.";1)=\"-\";-1*DROITE(E".$compteur.";8);E".$compteur.")*24")."</td>";
    	$text	.=	"<td style='text-align:right;'>".(($mois == $mois_liste && $annee == $annee_liste) ? "0" : "=SI(GAUCHE(K".$compteur.";1)=\"-\";-1*DROITE(K".$compteur.";8);K".$compteur.")*24")."</td>";
    	$text	.=	"<td style='text-align:right;'>=SI(ESTNUM(P".$compteur."); SI(P".$compteur." + (-2) * O".$compteur." > 0; P".$compteur." + (-2) * O".$compteur."; \"\"); \"\")</td>";
    	$text	.=	"<td style='text-align:right;'>=SI(ESTNUM(P".$compteur."); SI(P".$compteur." + (-2) * O".$compteur." > 0; (P".$compteur." + (-2) * O".$compteur.") * F".$compteur."; \"\"); \"\")</td>";
    	$text	.=	"</tr>";
    	$compteur ++;
    }
    
    $text .= "</table>";
    
    echo $text;
}