<?
// include																																								
include "inc/config.php";
require('pdf/fpdf.php');
include_once("inc/fonctions_calcul_synthese.php");

$query_cm = "SELECT * FROM ".$TblCM." WHERE id_cm = ".$_GET["id_contrat"];
$result_cm = mysql_query($query_cm);
if (mysql_num_rows($result_cm) > 0){
    $data = mysql_fetch_array($result_cm);
    $id_client_fk_contrat   	= $data["id_client_fk"];
    $mode_facturation			= getunicdata($TblListe,"id_liste = ".$data["paiement"],"libelle");
    $periodicite				= getunicdata($TblListe,"id_liste = ".$data["periodicite"],"libelle");
    $num_cm 					= $data["num_cm"];
    $date_debut 				= explode('-', $data["date_debut"]);
    $DateDebut	       			= $data["date_debut"];
    $Duree    	       			= $data["duree"];
    $date_fin   				= explode('-', $data["date_fin"]);
    $DateFin	       			= $data["date_fin"];
    $quantite_cm				= $data["quantite"];
    $quantite_H 				= strtok($quantite_cm,":");
    $quantite_M 				= strtok(":");
    $excedent_autorise_cm		= $data["excedent_autorise"];
    $excedent_autorise_H		= strtok($excedent_autorise_cm,":");
    $excedent_autorise_M		= strtok(":");
    $plafonner                  = $data["plafonner"];
    $plafond                    = $data["plafond"];
    $plafond_H                  = strtok($data["plafond"],":");
    $plafond_M	                = strtok(":");
    $solde_initial              = $data["solde_initial"];
    $solde_initial_H            = strtok($data["solde_initial"],":");
    $solde_initial_M	        = strtok(":");
    $telemaintenance			= $data["telemaintenance"];
}

calcul_synthese_contrat($_GET["id_contrat"], $DateDebut, $Duree, $DateFin, array($solde_initial_H, $solde_initial_M), array($quantite_H, $quantite_M), $plafonner, array($plafond_H, $plafond_M));


if ($Log_id_client == $id_client_fk_contrat || ($LogProfil == "ADM")){
	// function de formatage des données																																
	function format($donnee,$type){
		switch ($type){
			case "date":
				$tab	=	explode('-',$donnee);
				$donnee	=	$tab[2]."/".$tab[1]."/".$tab[0];
				break;
			
			case "time":
				if ($donnee){
					$tab	=	explode(':',$donnee);
					$donnee = ($tab[0] == "00" && $tab[1]== "00") ? "" : $tab[0]."h".$tab[1];
				}
				break;
		}
		return $donnee;
	}
	// function de formatage des données																																
	
	// parmètrage pdf																																					
	$pdf	=	new FPDF('L','mm','A4');
	$pdf	->	SetFont('Arial','B',15);
	$pdf	->	AddPage();
	define	("HAUTEUR_PAGE",180);
	$mois_fr =	Array(						 
						"01" => "Janvier"	,
						"02" => "Février"	,
						"03" => "Mars"		,
						"04" => "Avril"		,
						"05" => "Mai"		,
						"06" => "Juin"		,
						"07" => "Juillet"	,
						"08" => "Août"		,
						"09" => "Septembre"	,
						"10" => "Octobre"	,
						"11" => "Novembre"	,
						"12" => "Décembre"	 
					);
	
	// tableau valeur 																																					
		$debug										= 	0;
		$valeur["initiale"]["y"]					=	$pdf->GetY();
		$valeur["initiale"]["x"]					=	$pdf->GetX();
		
		// colonne de titre										
		$valeur["colonne"]["y"]						= 	6;
		$valeur["colonne"]["x_haut_gauche"]			= 	65;
		$valeur["colonne"]["x_haut_centre"]			= 	160;
		$valeur["colonne"]["date_heure"]			= 	53;
		
		// tableau interventions															
		$valeur["tableau"][0]["x"]		 	= 	12;							//	num_fiche	
		$valeur["tableau"][0]["libelle"]	= 	"N°\nfiche";				//				
		$valeur["tableau"][0]["align"]		= 	"C";						//				
		$valeur["tableau"][0]["format"]		= 	"texte";					//				
		
		$valeur["tableau"][1]["x"]			= 	20;							//	num_affaire	
		$valeur["tableau"][1]["libelle"]	= 	"N° Affaire\n/ Logiciel";	//				
		$valeur["tableau"][1]["align"]		= 	"C";						//				
		$valeur["tableau"][1]["format"]		= 	"texte";					//				
		
		$valeur["tableau"][2]["x"]			= 	25;							//	demandeur	
		$valeur["tableau"][2]["libelle"]	= 	"Demandeur\nClient";		//				
		$valeur["tableau"][2]["align"]		= 	"L";						//				
		$valeur["tableau"][2]["format"]		= 	"texte";					//				
		
		$valeur["tableau"][3]["x"]			= 	20;							//	date		
		$valeur["tableau"][3]["libelle"]	= 	"Date de\ndemande";			//				
		$valeur["tableau"][3]["align"]		= 	"C";						//				
		$valeur["tableau"][3]["format"]		= 	"date";						//				
		
		$valeur["tableau"][4]["x"]		 	= 	100;						//	intervention
		$valeur["tableau"][4]["libelle"]	=	"Intervention";				//				
		$valeur["tableau"][4]["align"]		= 	"L";						//				
		$valeur["tableau"][4]["format"]		= 	"texte";					//				
		
		$valeur["tableau"][5]["x"]		 	= 	20;							//	date_inter	
		$valeur["tableau"][5]["libelle"]	= 	"Dates\nIntervent°";		//				
		$valeur["tableau"][5]["align"]		= 	"C";						//				
		$valeur["tableau"][5]["format"]		= 	"date";						//				
		
		$valeur["tableau"][6]["x"]			= 	20;							//	trajet		
		$valeur["tableau"][6]["libelle"]	= 	"Trajet en\nheures";		//				
		$valeur["tableau"][6]["align"]		= 	"C";						//				
		$valeur["tableau"][6]["format"]		= 	"time";						//				
		
		$valeur["tableau"][7]["x"]			= 	20;							//	temps_site	
		$valeur["tableau"][7]["libelle"]	= 	"Temps\nsur site";			//				
		$valeur["tableau"][7]["align"]		= 	"C";						//				
		$valeur["tableau"][7]["format"]		= 	"time";						//				
		
		$valeur["tableau"][8]["x"]			= 	20;							//	temps_bureau
		$valeur["tableau"][8]["libelle"]	= 	"Temps\nau bureau";			//				
		$valeur["tableau"][8]["align"]		= 	"C";						//				
		$valeur["tableau"][8]["format"]		= 	"time";						//				
		
		$valeur["tableau"][9]["x"]		 	= 	20;							//	Lieu		
		$valeur["tableau"][9]["libelle"]	= 	"Lieu";						//				
		$valeur["tableau"][9]["align"]		= 	"C";						//				
		$valeur["tableau"][9]["format"]		= 	"texte";					//				
	
	// contenu																																							
		// titre																																						
			// nom du client																																			
			$pdf->MultiCell(
								$valeur["colonne"]["x_haut_gauche"]											,
								$valeur["colonne"]["y"]														,
								getunicdata($TblClient,"id_client=".$id_client_fk_contrat,"raison_sociale")	,
								$debug																		,
								"L"
							);
			
			// Titre suivi CM																																			
			$pdf->SetXY		($valeur["initiale"]["x"]+$valeur["colonne"]["x_haut_gauche"],$valeur["initiale"]["y"]);
			$pdf->MultiCell	(
								$valeur["colonne"]["x_haut_centre"]			,
								$valeur["colonne"]["y"]						,
								strtoupper("suivi contrat de maintenance")	,
								$debug										,
								"C"
							);
			
			// Edite le <date> à <heure>																																
			$pdf->SetXY		($valeur["initiale"]["x"]+$valeur["colonne"]["x_haut_gauche"]+$valeur["colonne"]["x_haut_centre"],$valeur["initiale"]["y"]);
			$pdf->SetFont	('Arial','',9);
			$localtime 		=	localtime();
			$localtime[1]	=	(strlen($localtime[1])==1) ? "0".$localtime[1] : $localtime[1] ;
			$pdf->MultiCell	(
								$valeur["colonne"]["date_heure"]										,
								$valeur["colonne"]["y"]													,
								chr(201)."dité le ".date("d/m/Y")." à ".$localtime[2]."h".$localtime[1]	,
								$debug																	,
								"R"
							);
		// titre																																						
		
		// num contrat + date debut  date fin																															
			$pdf->SetXY		($valeur["colonne"]["x_haut_gauche"]+$valeur["initiale"]["x"],$valeur["initiale"]["y"]+$valeur["colonne"] ["y"]);
			$pdf->SetFont	('Arial','',9);
			$pdf->MultiCell	(
								$valeur["colonne"]["x_haut_centre"]														,
								$valeur["colonne"]["y"]																	,
								"n°".$num_cm." du ".$date_debut[2]." ".$mois_fr[$date_debut[1]].						 
								" ".$date_debut[0]." au ".$date_fin[2]." ".$mois_fr[$date_fin[1]]." ".$date_fin[0]		,
								$debug																					,
								"C"
							);
		// num contrat + date debut  date fin																															
		
		// sous titre (mois + utilisation NetViewer)																													
			// mois																																						
			$pdf->SetFont	('Arial','B',15);
			$tab		=	explode("/",$_GET["mois"]);
			$mois_annee =	"Mois de ".$mois_fr[$tab[0]]." ".$tab[1];
			$pdf->MultiCell(
								$valeur["colonne"]["x_haut_gauche"]	,
								$valeur["colonne"]["y"]				,
								$mois_annee							,
								$debug								,
								"L"
							);
			// si utilisation de NetViever
			if ($telemaintenance){
				$pdf->SetXY		($valeur["colonne"]["x_haut_gauche"]+$valeur["initiale"]["x"],$valeur["initiale"]["y"]+($valeur["colonne"]["y"]*2));
				$pdf->SetFont	('Arial','B',12);
				$pdf->SetTextColor(153,51,0);
								$pdf->MultiCell	(
								$valeur["colonne"]["x_haut_centre"]			,
								$valeur["colonne"]["y"]						,
								"Droit annuel pour télémaintenance"		,
								$debug										,
								"C"
							);
				/*
				$pdf->MultiCell	(
								$valeur["colonne"]["x_haut_centre"]			,
								$valeur["colonne"]["y"]						,
								"Droit annuel d'utilisation NetViewer®"		,
								$debug										,
								"C"
							);
				*/
			}
		// sous titre (mois + utilisation NetViever)																													
		
		// saut de ligne avant le tableau																																
			$pdf->Ln();
		// saut de ligne avant le tableau																																
		
		// tableau des intervention																																		
			// legende																																					
					$pdf->SetFont	('Arial','B',10);
					$pdf->SetTextColor(0,0,0);
					// valeur pour incrementation colonne										
					$valeur_courante_x = $valeur["initiale"]["x"];
					$valeur_courante_y = $valeur["initiale"]["y"]+($valeur["colonne"] ["y"]*4);
					// valeur pour incrementation colonne										
					foreach ($valeur["tableau"] as $key => $value){
						$pdf->SetXY	(// position du "curseur"										
										$valeur_courante_x,
										$valeur_courante_y
									);
						$pdf->MultiCell(// ecriture														
										$value["x"]						,
										$valeur["colonne"]["y"]			,
										$value["libelle"]				,
										$debug							,
										"C"
									);
						$valeur_courante_x	+=	$value["x"];
						$pdf->Line($valeur_courante_x  ,	($valeur["initiale"]["y"]+($valeur["colonne"]["y"]*4)),	$valeur_courante_x,			($valeur["initiale"]["y"]+($valeur["colonne"] ["y"]*6)));
					}
					// tracage des lignes plus grosses que les autre (pour la legende)
					$pdf->SetLineWidth(0.5);
					$pdf->Line($valeur["initiale"]["x"],	$valeur["initiale"]["y"]+($valeur["colonne"] ["y"]*4),	$valeur_courante_x,			$valeur["initiale"]["y"]+($valeur["colonne"] ["y"]*4));
					$pdf->Line($valeur["initiale"]["x"],	$valeur["initiale"]["y"]+($valeur["colonne"] ["y"]*6),	$valeur_courante_x,			$valeur["initiale"]["y"]+($valeur["colonne"] ["y"]*6));
					$pdf->Line($valeur["initiale"]["x"],	$valeur["initiale"]["y"]+($valeur["colonne"] ["y"]*4),	$valeur["initiale"]["x"],	$valeur["initiale"]["y"]+($valeur["colonne"] ["y"]*6));
					$pdf->Line($valeur_courante_x	   ,	$valeur["initiale"]["y"]+($valeur["colonne"] ["y"]*4),	$valeur_courante_x,			$valeur["initiale"]["y"]+($valeur["colonne"] ["y"]*6));
			// legende																																					
			
			// contenu																																					
			$date		=	explode ("/",$_GET["mois"]);
			$date_debut	=	$date[1]."-".$date[0].'-01';
			$date_fin	=	date("Y-m-d", mktime(0, 0, 0, ($date[0]+1), 0, $date[1]));
			$query	=	"	SELECT
							      concat(num_tache_client,'-',num_intervention_demande) as num,
							      num_affaire,
							      demandeur,
							      date_demande,
							      titre,
							      date_realisation,
							      temps_trajet,
							      SEC_TO_TIME(sum(TIME_TO_SEC(temps_intervention_site))) as temps_site,
								  SEC_TO_TIME(sum(TIME_TO_SEC(temps_intervention_bureau))) as temps_bureau,
								  nom_site
							
							FROM t95_demande_intervention
							INNER JOIN t96_intervention ON id_demande_tache = id_demande_tache_fk
							LEFT JOIN t01_08_client_logiciel ON id_client_logiciel = id_client_logiciel_fk
							LEFT JOIN t08_logiciel ON id_logiciel = id_logiciel_fk
							LEFT JOIN t17_site ON id_site_fk = id_site
							LEFT JOIN t97_intervenant_tache ON id_intervention = id_intervention_fk
							
							WHERE id_cm_fk = ".$_GET["id_contrat"]." AND date_realisation BETWEEN '".$date_debut."' AND '".$date_fin."'
							
							
							GROUP BY
							      num,
							      nom_logiciel,
							      demandeur,
							      date_demande,
							      titre,
							      date_realisation,
							      temps_trajet,
							      nom_site
							
							ORDER BY date_realisation, id_demande_tache, id_intervention ";
			$result	= mysql_query ($query);
			// valeur pour incrementation colonne										
			$pdf->SetLineWidth(0.2);
			$hauteur_font_tab_inter	=	7	;
			$pdf->SetFont	('Arial','',$hauteur_font_tab_inter);
			$valeur_courante_x 	=	$valeur["initiale"]["x"];
			$valeur_courante_y 	= 	($valeur["initiale"]["y"]+($valeur["colonne"]["y"]*6));
			// valeur pour incrementation colonne										
			if (mysql_num_rows($result)){
				while ($data = mysql_fetch_array($result)){
					$y_max			=	0;
					$hauteur 	 	=	0;
					$hauteur_max 	=	0;
					for ($i=0;$i<count($valeur["tableau"]);$i++){
						$texte		=	format($data[$i],$valeur["tableau"][$i]["format"]);
						$hauteur 	=	floor(($pdf->GetStringWidth($texte)/$valeur["tableau"][$i]["x"])*$hauteur_font_tab_inter);
						$hauteur_max=	($hauteur_max < $hauteur) ? $hauteur : $hauteur_max ;
					}
					if (($valeur_courante_y+$hauteur_max) > HAUTEUR_PAGE){
						$pdf->AddPage();
						$valeur_courante_x	= 	$valeur["initiale"]["x"];
						$valeur_courante_y	=	$valeur["initiale"]["y"];
					}
					for ($i=0;$i<count($valeur["tableau"]);$i++){
						$pdf->SetXY	(	// position du "curseur"										
										$valeur_courante_x,
										$valeur_courante_y
									);
						$pdf->MultiCell(// ecriture														
										$valeur["tableau"][$i]["x"]							,
										$valeur["colonne"]["y"]								,
										format($data[$i],$valeur["tableau"][$i]["format"])	,
										$debug												,
										$valeur["tableau"][$i]["align"]	 					 
									);
						$valeur_courante_x	+=	$valeur["tableau"][$i]["x"];
						$y_max = ($y_max < $pdf->GetY()) ? $pdf->GetY() : $y_max ;
					}
					
					// Gestion du quadrillage															
						$pdf->Line($valeur["initiale"]["x"],$y_max,$valeur_courante_x,$y_max);			
						$valeur_courante_x	=	$valeur["initiale"]["x"];								
						for ($i=0;$i<(count($valeur["tableau"])+1);$i++){								
							// line horizontale bas														
							$pdf->Line($valeur_courante_x,$valeur_courante_y,$valeur_courante_x,$y_max);
							$valeur_courante_x	+=	$valeur["tableau"][$i]["x"];
						}
						// line horizontale haut													
						$pdf->Line($valeur["initiale"]["x"],$valeur_courante_y,$valeur_courante_x,$valeur_courante_y);		
					// Gestion du quadrillage														
					
					$valeur_courante_x	=	$valeur["initiale"]["x"];
					$valeur_courante_y	=	$y_max;
				}
				// contenu																																				
				
				// sous-total et total																																	
					$pdf->SetFont	('Arial','B',11);
					// valeur pour incrementation colonne											
					$valeur_courante_x	=	$valeur["initiale"]["x"];
					$valeur_courante_y	=	$y_max;
					for ($i=0;$i<5;$i++){$valeur_courante_x += $valeur["tableau"][$i]["x"];}
					// valeur pour incrementation colonne											
					
					// Si saut de page																
						if (($valeur_courante_y+$valeur["colonne"]["y"]) > HAUTEUR_PAGE){
							$pdf->AddPage();
							$valeur_courante_y	=	$valeur["initiale"]["y"];
						}
					// Si saut de page																
					$pdf->SetXY	(	// position du "curseur"										
										$valeur_courante_x									,
										$valeur_courante_y
									);
					$pdf->MultiCell(// ecriture														
										$valeur["tableau"][5]["x"]							,
										$valeur["colonne"]["y"]								,
										"S/TOTAL"											,
										1													,
										"L"								 					 
									);
					
					$valeur_courante_x += $valeur["tableau"][5]["x"];
					
					$pdf->SetXY	(	// position du "curseur"										
										$valeur_courante_x										   ,
										$valeur_courante_y												 		
									);
					$temps_trajet_total	=	getunicdata(											
											$TblIntervention,										
											"id_cm_fk = ".$_GET["id_contrat"]."						
											 AND date_realisation BETWEEN 							
											 '".$date_debut."' AND '".$date_fin."'",				
											 'SEC_TO_TIME(sum(TIME_TO_SEC(temps_trajet))) 			
											 as temps_total_trajet');
					
					$pdf->MultiCell(// ecriture														
										$valeur["tableau"][6]["x"]								   ,
										$valeur["colonne"]["y"]									   ,
										format($temps_trajet_total,"time")   					   ,
										1												 	  	   ,
										"C"	 					 									
									);
					
					$valeur_courante_x += $valeur["tableau"][6]["x"];
					
					$query	=	" SELECT
							      SEC_TO_TIME(sum(TIME_TO_SEC(temps_intervention_bureau)))	as temps_bureau	,
							      SEC_TO_TIME(sum(TIME_TO_SEC(temps_intervention_site)))	as temps_site	,
								  SEC_TO_TIME(sum(TIME_TO_SEC(temps_intervention_site)+TIME_TO_SEC(temps_intervention_bureau))+TIME_TO_SEC('".$temps_trajet_total."'))	as temps_total	 
								
								FROM 
										  t96_intervention 
								LEFT JOIN t97_intervenant_tache ON id_intervention = id_intervention_fk
								
								WHERE id_cm_fk = ".$_GET["id_contrat"]." AND date_realisation BETWEEN '".$date_debut."' AND '".$date_fin."'";
					
					$result	=	mysql_query ($query);
					$data 	= 	mysql_fetch_array($result);
					
					$pdf->SetXY	(	// position du "curseur"										
										$valeur_courante_x										   ,
										$valeur_courante_y											
									);
					$pdf->MultiCell(// ecriture														
										$valeur["tableau"][7]["x"]								   ,
										$valeur["colonne"]["y"]									   ,
										format($data["temps_site"],'time')		  				   ,
										1												 	  	   ,
										"C"								 					 		
									);
					
					$valeur_courante_x += $valeur["tableau"][7]["x"];
					
					$pdf->SetXY	(	// position du "curseur"										
										$valeur_courante_x										   ,
										$valeur_courante_y											
									);
					$pdf->MultiCell(// ecriture														
										$valeur["tableau"][6]["x"]								   ,
										$valeur["colonne"]["y"]									   ,
										format($data["temps_bureau"],'time')	  				   ,
										1												 	  	   ,
										"C"	 					 									
									);
					
					// valeur pour incrementation colonne											
					$valeur_courante_x	=	$valeur["initiale"]["x"];
					for ($i=0;$i<5;$i++){$valeur_courante_x += $valeur["tableau"][$i]["x"];}
					$valeur_courante_y	=	$pdf -> GetY();
					// valeur pour incrementation colonne											
					
					// tracage lignes																
						$pdf->SetLineWidth(0.5);
					// tracage lignes																
					
					// Si saut de page																
					if (($valeur_courante_y+$valeur["colonne"]["y"]) > HAUTEUR_PAGE){
						$pdf->AddPage();
						$valeur_courante_y	=	$valeur["initiale"]["y"];
					}
					// Si saut de page																
					
					$pdf->SetXY	(	// position du "curseur"										
										$valeur_courante_x										   ,
										$valeur_courante_y											
									);
					$pdf->MultiCell(// ecriture														
										$valeur["tableau"][6]["x"]								   ,
										$valeur["colonne"]["y"]									   ,
										"TOTAL"										  			   ,
										"LTB"											 	   	   ,
										"L" 					 									
									);
					
					$valeur_courante_x	+=	$valeur["tableau"][6]["x"];
					
					$pdf->SetXY	(	// position du "curseur"										
										$valeur_courante_x										   ,
										$valeur_courante_y														
									);
					$temps_total	=	$data["temps_total"];
					$pdf->MultiCell(// ecriture														
										$valeur["tableau"][7]["x"]+$valeur["tableau"][8]["x"]+		
										$valeur["tableau"][9]["x"]	   							   ,
										$valeur["colonne"]["y"]									   ,
										format($temps_total,'time')					  			   ,
										"RTB"											 		   ,
										"C" 					 									
									);
				// sous-total et total																																	
			}else{
				// si aucunes interventions n'est effectué																												
				$temps_total = "00:00:00";
				$pdf->SetY	(	// position du "curseur"											
										$valeur["initiale"]["y"]*5									
									);
				// si aucunes interventions n'est effectué																												
			}
		// tableau des intervention																																		
		
		// tableau de resumé																																			
			    $query = "SELECT
						      solde_debut, excedent_facture, valide_excedent, commentaire_excedent, a_reporter
			   			   FROM ".$TblHistoriqueSolde."
							WHERE id_cm_fk=".$_GET["id_contrat"]." AND annee_mois =".$date[1].$date[0];
			     $result2	=	mysql_query($query);
			     $data2		=	mysql_fetch_array($result2);
			     
			     $solde_debut            =   $data2["solde_debut"];
			     $excedent_facture       =   $data2["excedent_facture"];
			     $valide_excedent        =   $data2["valide_excedent"];
			     $commentaire_excedent   =   $data2["commentaire_excedent"];
			     $a_reporter             =   $data2["a_reporter"];
				 /*$data4["solde"] = sec_to_time(($quotas_mois + $solde_deb)-time_to_sec($conso)+(time_to_sec($excedent)*$signe));*/
			// calcul du solde début de mois																															
			
			//taille ligne et ecriture et position curseur										
				$pdf->SetLineWidth(0.2);
				$pdf->SetFont	('Arial','B',11);
				
				$position_colonne 	=	$valeur["initiale"]["x"]+$valeur["tableau"][0]["x"]+$valeur["tableau"][1]["x"]+	$valeur["tableau"][2]["x"];
				$taille_colonne		=	$valeur["tableau"][0]["x"]+$valeur["tableau"][1]["x"]+	$valeur["tableau"][2]["x"];
				$valeur_courante_y	=	$pdf->GetY();
				
				// Si saut de page																
				if (($valeur_courante_y+$valeur["colonne"]["y"]) > HAUTEUR_PAGE){
					$pdf->AddPage();
					$valeur_courante_x	= 	$valeur["initiale"]["x"];
					$valeur_courante_y	=	$valeur["initiale"]["y"];
				}
				// Si saut de page																
			//taille ligne et ecriture et position curseur										
			 
			$pdf->MultiCell(// ecriture															 
										$taille_colonne											,
										$valeur["colonne"]["y"]								 	,
										"Solde début de mois"	  							 	,
										1													 	,
										"L" 					 								 
									);
			$pdf->SetXY	(	// position du "curseur"											
										$position_colonne									   ,
										$valeur_courante_y										
									);
			$pdf->MultiCell(// ecriture															
										$valeur["tableau"][3]["x"]							   ,
										$valeur["colonne"]["y"]								   ,
										format($solde_debut,"time")						   ,
										1													   ,
										"C" 					 		 						
									);
			// Si saut de page																	
				if (($valeur_courante_y+$valeur["colonne"]["y"]) > HAUTEUR_PAGE){
					$pdf->AddPage();
					$valeur_courante_y	=	$valeur["initiale"]["y"];
				}
			// Si saut de page																	
			$valeur_courante_y	=	$pdf->GetY();
			$pdf->MultiCell(// ecriture															
										$taille_colonne										   ,
										$valeur["colonne"]["y"]								   ,
										"Consommation"										   ,
										1													   ,
										"L" 					 		 						
									);
			$pdf->SetXY	(	// position du "curseur"											
										$position_colonne									   ,
										$valeur_courante_y										
									);
			$pdf->MultiCell(// ecriture															
										$valeur["tableau"][3]["x"]							   ,
										$valeur["colonne"]["y"]								   ,
										format($temps_total,"time")							   ,
										1													   ,
										"C" 					 		 						
									);
			
			
			// calcul solde actuel, excedent facturé et solde fin de mois
			
			
			if ($valide_excedent){
				// Si saut de page																	
				if (($valeur_courante_y+$valeur["colonne"]["y"]) > HAUTEUR_PAGE) $pdf->AddPage();	
				// Si saut de page																	
				$valeur_courante_y	=	$pdf->GetY();
				$pdf->MultiCell(// ecriture															
											$taille_colonne										   ,
											$valeur["colonne"]["y"]								   ,
											"Excédent facturé"									   ,
											1													   ,
											"L" 					 		 						
										);
				$pdf->SetXY	(	// position du "curseur"											
											$position_colonne									   ,
											$valeur_courante_y										
										);
				$pdf->MultiCell(// ecriture															
											$valeur["tableau"][3]["x"]							   ,
											$valeur["colonne"]["y"]								   ,
											format($excedent_facture,"time")	  				   ,
											1													   ,
											"C" 					 		 						
										);
				$pdf->SetXY	(	// position du "curseur"											
											$position_colonne+$valeur["tableau"][3]["x"]		   ,
											$valeur_courante_y										
										);
				$pdf->SetFont	('Arial','',9);
				$pdf->MultiCell(// ecriture															
											$valeur["tableau"][4]["x"]+$valeur["tableau"][5]["x"]  ,
											$valeur["colonne"]["y"]								   ,
											$commentaire_excedent       		 				   ,
											0													   ,
											"L" 					 		 						
										);
			}
			
			// Si saut de page																	
			if (($valeur_courante_y+$valeur["colonne"]["y"]) > HAUTEUR_PAGE) $pdf->AddPage();	
			// Si saut de page																	
			$valeur_courante_y	=	$pdf->GetY();
			$pdf->SetFont	('Arial','B',11);
			$pdf->MultiCell(// ecriture															
										$taille_colonne										   ,
										$valeur["colonne"]["y"]								   ,
										"A reporter"				 	   				       ,
										1													   ,
										"L" 					 		 						
									);
			$pdf->SetXY	(	// position du "curseur"											
										$position_colonne									   ,
										$valeur_courante_y										
									);
			$pdf->MultiCell(// ecriture															
										$valeur["tableau"][3]["x"]							   ,
										$valeur["colonne"]["y"]								   ,
										format($a_reporter,"time")				               ,
										1													   ,
										"C" 					 		 						
									);
		// tableau de resumé																																			
	// contenu																																							
	
	// sorti du pdf																																						
	$pdf->Output();
}else{
	ERROR("Le numéro de contrat ne correspond pas");
}


function sec_to_time($second){
	$date 	= 	"";
	// négatif 
	if ($second < 0){
		$date .= "-";
		$second = $second*-1;
	}
	// heure	
	$heure 	= (int) ($second/3600);
	$date 	.=	(strlen($heure) == 1) ? "0".$heure : $heure;
	$date 	.=	":";
	$reste	=	abs($second)%3600;
	// Minute	
	$minut	=	(int) ($reste/60);
	$date 	.=	(strlen($minut) == 1) ? "0".$minut : $minut;
	$date 	.=	":";
	// secondes	
	$second	=	$reste%60;
	$date 	.=	(strlen($second) == 1) ? "0".$second : $second;
	return $date;
}

function time_to_sec($heure){
	$second = 0;
	$tab_heure = explode(':', $heure);
	$taux = 60*60;
	foreach($tab_heure as $key => $value){
		$second += $value*$taux;
		$taux = $taux/60;
	}
	return $second;
}