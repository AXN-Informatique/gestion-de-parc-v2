<?
// include																																								
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

// ---------------------------------------------------------------------
/* get_unic_data - Renvoie une donnée unique. Contraintes :
 - SQL ne doit renvoyer qu'1 ligne
 - SQL ne doit renvoyer qu'1 champ
 $Table (char): Nom de la table
 $Where (char): Clause SQL WHERE
 $Champ (char): Nom du champ à renvoyer
 */
function get_unic_data($Table, $Where, $Champ) {
    if ($Where != "") { $Where = " WHERE ".$Where; }
    $query = "SELECT ".$Champ." FROM ".$Table.$Where;

    $result = @mysql_query($query);
    if (mysql_error()){
        $msg_erreur = mysql_error();
        // / Gestion des erreurs
        die($msg_erreur."<br><br>".$query);
    }
    switch (mysql_num_rows($result)) {
        case 0  :
            //die("Aucune ligne renvoyée");
            return "";
            break;
        case 1  :
            $row = mysql_fetch_row($result);
            return $row[0];
            break;
        default :
            die("<b>fonction <i>get_unic_data</i> :</b> Plusieurs lignes renvoyées<br>".$query);
            break;
    }
}
// ---------------------------------------------------------------------

WriteTitrePage("Création des fiches de prise de main à distance", "");
$msg_fin_traitement = "";
$msg_erreur = "";
$sql_erreur="";
$nb_insertions = 0;
if (!empty($_SESSION["Log_login"]) && $LogProfil == "ADM"){
if ($_POST['generer']){
	// récupère les posts
	foreach($_POST as $id => $valeur){
		$$id = $valeur;
	}
	//print_r($_POST);die();
	//////////////////////////////////////////////////////////////////////////////////////////////////////
	// ----------- tests de la saisie --------------------------------------------------------------------
	// N° contrat obligatoire
	if(!$_POST['id_contrat']){
		$msg_erreur .= "/!\ Le numéro du contrat est obligatoire.<br>";
	}
	// Dates obligatoires et format respecté
	if(!ereg('([0-9]{2})/([0-9]{2})/([0-9]{4})', $date_debut, $arr_date_debut)){
		$msg_erreur .= "/!\ Date de la première fiche non reconnue (format 01/mm/aaaa attendu).<br>";
	}
	if (!ereg('([0-9]{2})/([0-9]{2})/([0-9]{4})', $date_fin, $arr_date_fin)){
	    $msg_erreur .= "/!\ Date de la dernière fiche non reconnue (format 01/mm/aaaa attendu).<br>";
	}
    if (!ereg('([0-9]{1,2}):([0-9]{2})', $temps_annee, $arr_temps_annee)){
        $msg_erreur .= "/!\ Temps à déduire non reconnue (format 00:00 attendu).<br>";
    }
    if ($msg_erreur == ""){
    	if ($temps_annee == '00:00'){
    		$msg_erreur .= "/!\ Pas de temps à déduire.<br>";
    	}
    }
    if ($msg_erreur == ""){
        if ($arr_temps_annee[2]>=60){
            $msg_erreur .= "/!\ Temps à déduire incorrect (zone minute limitée à 59).<br>";
        }
    }
    
	if (!isset($titre_demande)){
	    $msg_erreur .= "/!\ Le titre de la demande est obligatoire.";	
	}	
    //////////////////////////////////////////////////////////////////////////////////////////////////////
	
    // traitement si tests des données OK
	if ($msg_erreur == ""){
		// initialisation des dates
		$date_debut_us    = $arr_date_debut[3].'-'.$arr_date_debut[2].'-01';
		$date_fin_us      = $arr_date_fin[3].'-'.$arr_date_fin[2].'-01';
		$date_demande     = $date_debut_us;
		// recherche des valeurs
		$id_client_fk     = get_unic_data($TblCM, "id_cm=".$id_contrat, "id_client_fk");		
        $nom_client       = get_unic_data($TblClient, "id_client=".$id_client_fk, "raison_sociale");
        $numero_contrat   = get_unic_data($TblCM, "id_cm=".$id_contrat, "num_cm");
        
        $date_debut_cm    = get_unic_data($TblCM, "id_cm=".$id_contrat, "date_debut");
        ereg('([0-9]{4})-([0-9]{1,2})-([0-9]{1,2})', $date_debut_cm, $arr_date_debut_cm);
        $date_fin_cm      = get_unic_data($TblCM, "id_cm=".$id_contrat, "date_fin");
        ereg('([0-9]{4})-([0-9]{1,2})-([0-9]{1,2})', $date_fin_cm, $arr_date_fin_cm);
        
		$arr_periode = array();
		$i = 0;
		while ($date_demande < $date_fin_us){
			echo $date_demande."<br>".$date_fin_us."<br>".$date_debut_us."<br>----------------<br>";
		    $arr_periode[$i]["date_demande"] = $date_demande;
		    ereg('([0-9]{4})-([0-9]{1,2})-([0-9]{1,2})', $date_demande, $arr_date_demande);
		    // selon positionnement du mois, calculé l'année de fin de la période :
		    $annee_fin_periode = ((int)$arr_date_demande[2] < (int)$arr_date_fin_cm[2]) ? $arr_date_demande[1] + 1 : $arr_date_demande[1];
		    $arr_periode[$i]["periode"]="Période de ".$arr_date_demande[2]."/".$arr_date_demande[1]." à ".$arr_date_fin_cm[2]."/".$annee_fin_periode;
		    
		    // passer à la période suivante :
		    $mois_suivant = $arr_date_fin_cm[2]+1;
		    $annee_suivante = ($mois_suivant == 13) ? $annee_fin_periode+ 1 : $annee_fin_periode;
		    $mois_suivant = ($mois_suivant==13) ? 1 : $mois_suivant;
		    $date_demande = $annee_suivante."-".$mois_suivant."-01";
		    echo $date_demande; die();
		    $i++;
		}
        print_r($arr_periode); die();
        BEGIN;
		// création d'une demande et un compte-rendu par année
		foreach($arr_periode as $indice => $arr_dates){
		if($sql_erreur == ""){
            $date_demande = $arr_dates["date_demande"];
            $libelle_periode = $arr_dates["periode"];
            // réinitialisation du tableau
            $arr_valeurs_compte_rendu = array();
            $arr_valeurs_demande = array();
            $arr_champs_compte_rendu = array();
            $arr_champs_demande=array();
			// date de demande en tableau
			ereg('([0-9]{4})-([0-9]{1,2})-([0-9]{1,2})', $date_demande, $arr_date_demande);
			$temps_annee_valeur = "'".$temps_annee.":00'";
			// valeurs identiques
	        $arr_champs_demande[]="titre";                $arr_valeurs_demande[]="'".$titre_demande."'";
	        $arr_champs_demande[]="id_client_fk";         $arr_valeurs_demande[]=$id_client_fk;
	        $arr_champs_demande[]="num_affaire";          $arr_valeurs_demande[]="'".$affaire."'";
	        $arr_champs_demande[]="probleme";             $arr_valeurs_demande[]="'Préventif'";
	        $arr_champs_demande[]="demandeur_axn";        $arr_valeurs_demande[]="'".$demandeur_axn."'";
	        $arr_champs_demande[]="temps_total";          $arr_valeurs_demande[]=$temps_annee_valeur;
	        $arr_champs_demande[]="id_etat_fk";           $arr_valeurs_demande[]="74"; // état TERMINE cf table t00_liste
	        
	        $arr_champs_compte_rendu[]="num_intervention_demande";                $arr_valeurs_compte_rendu[]=1;
	        $arr_champs_compte_rendu[]="temps_intervention";                      $arr_valeurs_compte_rendu[]=$temps_annee_valeur;
	        $arr_champs_compte_rendu[]="id_cm_fk";                                $arr_valeurs_compte_rendu[]=$id_contrat;
	        $arr_champs_compte_rendu[]="sujet_maintenance";                       $arr_valeurs_compte_rendu[]="1";
			
			
			// recherche des valeurs propres à la demande
            $id_num_tache = get_unic_data($TblDemandeInter, "id_client_fk=".$id_client_fk, "MAX(num_tache_client)");
            $id_num_tache = (is_null($id_num_tache)) ? 1 : $id_num_tache+1;
			
			$mois_demande = " - Mois ".$arr_date_demande[2]."/".$arr_date_demande[1];
			
	        $arr_champs_demande[]="num_tache_client";      $arr_valeurs_demande[]=$id_num_tache;
	        $arr_champs_demande[]="date_demande";          $arr_valeurs_demande[]="'".$date_demande."'"; 
		    $arr_champs_demande[]="description_tache";     $arr_valeurs_demande[]="'".str_replace('"', '', str_replace("\'", "''", $description_demande))."'";
                        
		    $sql_champs_demande = implode(", ", $arr_champs_demande);
            $sql_valeurs_demande = implode(", ", $arr_valeurs_demande);
			$sql_demande = "INSERT INTO ".$TblDemandeInter."
			                  (".$sql_champs_demande.")
			                  VALUES (".$sql_valeurs_demande.")
			              ";
			$result = mysql_query($sql_demande) or ERROR(mysql_error()."<br><br>".$sql_demande);
			
			if ($result){
				// compte-rendu
				$id_demande_fk = mysql_insert_id();
				$arr_champs_compte_rendu[]="id_demande_tache_fk";                $arr_valeurs_compte_rendu[]=$id_demande_fk;
				$arr_champs_compte_rendu[]="date_realisation";                   $arr_valeurs_compte_rendu[]="'".$date_demande."'";
				$arr_champs_compte_rendu[]="compte_rendu";                       $arr_valeurs_compte_rendu[]="'".str_replace('"', '', str_replace("\'", "''", $libelle_periode." ".$compte_rendu))."'";

				$sql_champs_compte_rendu = implode(", ", $arr_champs_compte_rendu);
	            $sql_valeurs_compte_rendu = implode(", ", $arr_valeurs_compte_rendu);
	            $sql_compte_rendu = "INSERT INTO ".$TblIntervention."
                              (".$sql_champs_compte_rendu.")
                              VALUES (".$sql_valeurs_compte_rendu.")
                          ";
	            $result = mysql_query($sql_compte_rendu) or ERROR(mysql_error()."<br><br>".$sql_compte_rendu);
	            if ($result){
	            	// intervenant et temps
	            	$id_user = 9; // VLC
	            	$id_compte_rendu_fk = mysql_insert_id();
	            	$sql_intervenant = "INSERT INTO ".$TblInterTache."
	            	                      (id_intervenant_fk, id_intervention_fk, temps_intervention_bureau)
	            	                      VALUES (".$id_user.", ".$id_compte_rendu_fk.", ".$temps_annee_valeur.")
	            	                  ";
	            	$result = mysql_query($sql_intervenant) or ERROR(mysql_error()."<br><br>".$sql_intervenant);
	            }
	            $nb_insertions++;
			}
			if (!$result){
				ROLLBACK;
				$sql_erreur = "Opération annulée.";
				$sql_erreur .= "Une erreur est survenue dans le traitement :<br>".$sql_demande."<br>---------<br>".$sql_compte_rendu;
			}
			// incrémenter la date du mois suivant
			
			$num_mois = $arr_date_demande[2];
			$num_annee = ($num_mois == 12) ? $arr_date_demande[1]+1 : $arr_date_demande[1];
			$num_mois = ($num_mois == 12)? 1 : $num_mois+1;
			$num_mois = ($num_mois < 10) ? '0'.$num_mois : $num_mois;
			$date_demande = $num_annee."-".$num_mois."-".$arr_date_demande[3];
		}
		if ($sql_erreur == ""){
			COMMIT;
			$msg_fin_traitement = "Traitement terminé pour le contrat n°".$numero_contrat." (".$nom_client.").<br>".$nb_insertions." demandes et compte-rendu créés du ".$date_debut." au ".$date_fin.".";
			unset($_POST);
		}
	   }
	}
}
if (!isset($_POST['generer']) || $msg_fin_traitement != "" ){
	// valeurs par défaut
	$id_contrat = NULL;
	$demandeur_axn = "VLC";
	$affaire = "NTRSupport®";
	$titre_demande = "NTRSupport® : Droit d utilisation annuel du logiciel de prise de main à distance (0 ou 1 serveur / nombre de postes illimités) dans le cadre du contrat de maintenance (déduit à la date anniversaire du CM)";
	$description_demande = $titre_demande;
	$compte_rendu = "dans la limite de la durée du présent contrat";
	$date_debut = "01/".date("m/Y");
	$date_fin = $date_debut;
	$temps_annee = "00:00";
}
?>
    <form action="<?= $FileName ?>" method="post" name="generer_bacula">
        <table border="0" width="95%" cellspacing="10" cellpadding="0" align="center">
            <?php if ($msg_erreur!=""):?>           <tr><td style="font-family:arial; color:red;" colspan="2"><?php echo $msg_erreur;?><br></td></tr><?php endif; ?>
            <?php if ($sql_erreur!=""):?>           <tr><td style="font-family:arial; color:red;" colspan="2"><?php echo $sql_erreur;?><br></td></tr><?php endif; ?>
            <?php if ($msg_fin_traitement!=""):?>   <tr><td style="font-family:arial; color:green;" colspan="2"><?php echo $msg_fin_traitement;?><br></td></tr><?php endif; ?>
            <tr><td class="TDFormTitre" colspan="2">Création de fiches d'intervention NTRSupport<br>Création d'une demande et d'un compte-rendu par date anniversaire.<br><br></td></tr>
            <tr>
                <td class="TDFormTitre">Contrat de maintenance n°</td>
                <td>
                    <select class="TDFormData" name="id_contrat">
                        <option value=""></option>
						<?
						$query = "SELECT id_cm, CONCAT(num_cm, ' ', raison_sociale, ' (', DATE_FORMAT(date_debut, '%d/%m/%Y'), '-', DATE_FORMAT(date_fin, '%d/%m/%Y'), ')') as libelle
						           FROM ".$TblCM." INNER JOIN ".$TblClient." ON id_client_fk = id_client
						           WHERE date_fin >= CURDATE()
						            ORDER BY num_cm DESC";
						$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
						while ($data = mysql_fetch_array($result)){
						    if ($data["id_cm"] == $id_contrat) {$selected = "selected";} else {$selected = "";}
						?>
						    <option value="<?= $data["id_cm"]?>" <?= $selected?>><?= $data["libelle"]?></option>
						<?
						}
						?>
                    </select>
                </td>
            </tr>
            <tr>
                <td class="TDFormTitre">Demandeur AXN (initiales)</td>
                <td class="TDFormData">
                    <input name="demandeur_axn" size="60" value="<?php echo $demandeur_axn; ?>">
                </td>
            </tr>
            <tr>
                <td class="TDFormTitre">Affaire</td>
                <td class="TDFormData">
                    <input name="affaire" size="60" value="<?php echo $affaire; ?>">
                </td>
            </tr>
            <tr>
                <td class="TDFormTitre">Titre de la demande</td>
                <td class="TDFormData">
                    <input name="titre_demande" size="60" value="<?php echo $titre_demande; ?>">
                </td>
            </tr>
            <tr>
                <td class="TDFormTitre">Description de la demande</td>
                <td class="TDFormData">
                    <textarea name="description_demande" cols="50" rows="3"><?php echo $description_demande; ?></textarea>
                </td>
            </tr>
            <tr>
                <td class="TDFormTitre">Description du compte rendu</td>
                <td class="TDFormData">
                    <textarea name="compte_rendu" cols="50" rows="3"><?php echo $compte_rendu; ?></textarea>
                </td>  
            </tr>
            <tr>
                <td class="TDFormTitre"></td>
                <td class="TDFormData">(sera précédé de 'Période du xx/xx/xxxx au xx/xx/xxxx '.)</td>
            </tr>
            <tr>
                <td class="TDFormTitre">Première fiche au</td>
                <td class="TDFormData">
                    <input name="date_debut" size="10" maxlength="10" value=<?php echo $date_debut; ?>>
                </td>
             </tr>
             <tr>
                <td class="TDFormTitre">Dernière fiche au</td>
                <td class="TDFormData">
                    <input name="date_fin" size="10" maxlength="10" value=<?php echo $date_fin; ?>>
                </td>
             </tr>
             <tr>
                <td class="TDFormTitre">Temps à déduire par année</td>
                <td class="TDFormData">
                    <input name="temps_annee" size="6" maxlength="5" value=<?php echo $temps_annee; ?>>
                </td>
             </tr>
            
            <tr>
                <td colspan="2" align="right"><br><input type="Submit" name="generer" value="Générer" class="BTNValidOff"></td>
        </table>
    </form>
<?php
	
}
?>