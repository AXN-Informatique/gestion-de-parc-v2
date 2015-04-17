<?php
include_once('inc/config.php');
include_once('fonctions.php');


// Calcul toutes les données relatives au calcul de la synthèse d'un contrat et les stock dans un tableau
/**
 * @param int $id_cm : ID du contrat
 * @param $date_debut (aaaa-mm-jj) : Date du début de contrat
 * @param int $duree : Durée du contrat
 * @param $date_fin (aaaa-mm-jj) : Date de fin de contrat
 * @param array $solde_initial : array(0 => heures, 1 => minutes) : Solde initial du contrat
 * @paramarray $quantite : array(0 => heures, 1 => minutes) : Quantite du contrat (chaque mois)
 * @param int $plafonner : 1 ou 0 : Le contrat est-il plafonné ?
 * @param array $plafond : array(0 => heures, 1 => minutes) : Plafond du contrat (maximum en debut de mois)
 * 
 * 
 * @return array : Retourne un tableau global avec tous les mois :
 *      -> pour chaque mois : [anneemois] => array retourné par la fonction "calcul_synthese_intermediaire_mois"
 */
function calcul_synthese_contrat($id_cm, $date_debut, $duree, $date_fin, $solde_initial, $quantite, $plafonner, $plafond)
{
    // Date de mise en place du module CM
    $annee_gestion_cm = "2007";
    $mois_gestion_cm = "08";
    
    
    $temp = explode('-', $date_debut);
    $mois_i = $temp[1] - 1;
    $annee_i = $temp[0];

    $temp = explode('-', $date_fin);
    $mois_fin = $temp[1];
    $annee_fin = $temp[0];

    $result = array();
    for ($num_mois = 0; $num_mois < $duree; $num_mois++)
    {
        $mois_i++;
        if ($mois_i == 13)
        {
            $annee_i = $annee_i + 1;
            $mois_i = 1;
        }
        if ($mois_i < 10) // Rajouter le 0 initial
        {
            $mois_i = '0'.$mois_i;
        }
        $i = $annee_i.$mois_i;
        
        // On ne compte pas les mois avant l'ouverture de l'application
        if ($i >= $annee_gestion_cm.$mois_gestion_cm)
        {
            $result[$i] = calcul_synthese_intermediaire_mois($id_cm, $solde_initial, $quantite, $plafonner, $plafond, $i);
            $solde_initial = array($result[$i]['a_reporter']['a_reporter_h'], $result[$i]['a_reporter']['a_reporter_m']);
        }
    }

    return $result;
}



// Calcul toutes les données relatives au calcul de la synthèse d'un mois précis de contrat et les stock dans un tableau
/**
 * @param int $id_cm : ID du contrat
 * @param array $report : array(0 => heures, 1 => minutes) : Report du mois précédent
 * @param array $quantite : array(0 => heures, 1 => minutes) : Quantite du contrat (chaque mois) -> $report + $quantite = solde debut de mois
 * @param int $plafonner : 1 ou 0 : Le contrat est-il plafonné ?
 * @param array $plafond : array(0 => heures, 1 => minutes) : Plafond du contrat (maximum en debut de mois)
 * @param int $annee_mois (aaaamm)
 * @param array $options : champs du formulaire de la synthèse mensuelle (éventuellement changé par quelqu'un) pour le mois $annee_mois
        -> pour prendre en compte les modifications du formulaire
        -> de la forme $options = array('excedent_facture'     => array('excedent_facture_h' => heures,
                                                                        'excedent_facture_m' => minutes),
                                        'valide_excedent'      => 1 ou 0, (=> case cochée ?)
                                        'commentaire_excedent' => 'commentaire',
                                        'plafonnement'         => 1 ou 0, (=> case cochée ?))
 *
 *
 * @return array : Retourne un tableau de la forme "cf return qui est clair"
 */
function calcul_synthese_intermediaire_mois($id_cm, $report, $quantite, $plafonner, $plafond, $annee_mois, $options = null)
{
    global $TblHistoriqueSolde;
    global $TblIntervention;
    
    // On fait le calcul avec ce qu'on a en base de données
    if (is_null($options))
    {
        $query = "SELECT
                      excedent_facture, valide_excedent, commentaire_excedent, plafonnement
    			  FROM ".$TblHistoriqueSolde."
    			  WHERE id_cm_fk =".$id_cm." AND annee_mois='".$annee_mois."'";
        $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        $data = mysql_fetch_array($result);
        if (mysql_num_rows($result) == 1) // C'est en base de données
        {
            $temp = explode(':', $data['excedent_facture']);
            $options = array('excedent_facture'     => array('excedent_facture_h' => $temp[0],
                                                             'excedent_facture_m' => $temp[1]),
                             'valide_excedent'      => $data['valide_excedent'],
                             'commentaire_excedent' => $data['commentaire_excedent'],
                             'plafonnement'         => $data['plafonnement']);
        }
        else // Ce n'est pas en base de données, on fait donc le calcul par défaut
        {
            $options = array('excedent_facture'     => array('excedent_facture_h' => 0,
                                                             'excedent_facture_m' => 0),
                             'valide_excedent'      => 0,
                             'commentaire_excedent' => '',
                             'plafonnement'         => $plafonner);
        }
    }

    // On écrit pour le tableau de "vrai" variable ($excendent_facture_h par exemple)
    foreach ($options as $key => $value)
    {
        if (is_array($value))
        {
            foreach ($value as $key => $val)
            {
                $$key = $val;
            }
        }
        else
        {
            $$key = $value;
        }
    }

    $mois = substr($annee_mois, 4, 2);
    $annee = substr($annee_mois, 0, 4);
    $debut = $annee."-".$mois."-01";
    $fin = $annee."-".$mois."-".date("d", mktime(0,0,0, $mois+1, 0, $annee));
    $consommation = getunicdata($TblIntervention, "id_cm_fk=".$id_cm." AND date_realisation BETWEEN '".$debut."' AND '".$fin."'", "SEC_TO_TIME(sum(TIME_TO_SEC(temps_intervention)))");
    $consommation = ($consommation == "") ? "00:00:00" : $consommation;
    $temporaire = explode(':', $consommation);
    
    $solde_debut = tempstoarray(tempstosec($report) + tempstosec($quantite));
    $solde_actuel = tempstoarray(tempstosec($solde_debut) - tempstosec($temporaire));
    
    if ($plafonnement == 1)
    {
    	$a_reporter = tempstoarray(min(tempstosec($solde_actuel) + (($valide_excedent == 1) ? tempstosec(array ($excedent_facture_h, $excedent_facture_m)) : 0), tempstosec($plafond) - tempstosec($quantite)));
    }
    else
    {
    	$a_reporter = tempstoarray(tempstosec($solde_actuel) + (($valide_excedent == 1) ? tempstosec(array ($excedent_facture_h, $excedent_facture_m)) : 0)); 
    }
    
    // Enregistrement base de données
    if (getrecordcount($TblHistoriqueSolde, "id_cm_fk = ".$id_cm." AND annee_mois = '".$annee_mois."'") == 0)
    {
        enregistrement_bdd_insert($TblHistoriqueSolde,
                                  array('id_cm_fk'              => $id_cm,
                                        'solde_debut'           => $solde_debut[0].":".$solde_debut[1],
                                        'excedent_facture'      => $excedent_facture_h.":".$excedent_facture_m,
                                        'valide_excedent'       => $valide_excedent,
                                        'commentaire_excedent'  => addslashes($commentaire_excedent),
                                        'plafonnement'          => $plafonnement,
                                        'a_reporter'            => $a_reporter[0].":".$a_reporter[1],
                                        'annee_mois'            => $annee_mois));
    }
    else
    {
        enregistrement_bdd_update($TblHistoriqueSolde,
                                  array('solde_debut'           => $solde_debut[0].":".$solde_debut[1],
                                        'excedent_facture'      => $excedent_facture_h.":".$excedent_facture_m,
                                        'valide_excedent'       => $valide_excedent,
                                        'commentaire_excedent'  => addslashes($commentaire_excedent),
                                        'plafonnement'          => $plafonnement,
                                        'a_reporter'            => $a_reporter[0].":".$a_reporter[1]),
                                 "id_cm_fk =".$id_cm." AND annee_mois = '".$annee_mois."'");
    }
    
    return array('solde_debut' => array('solde_debut_h' => $solde_debut[0],
                                        'solde_debut_m' => $solde_debut[1]),
                 'consommation' => array('consommation_h' => $temporaire[0],
                                         'consommation_m' => $temporaire[1]),
                 'solde_actuel' => array('solde_actuel_h' => $solde_actuel[0],
                                         'solde_actuel_m' => $solde_actuel[1]),
                 'excedent_facture' => array('excedent_facture_h' => $excedent_facture_h,
                                             'excedent_facture_m' => $excedent_facture_m),
                 'valide_excedent' => $valide_excedent,
                 'commentaire_excedent' => $commentaire_excedent,
                 'plafonnement' => $plafonnement,
                 'a_reporter' => array('a_reporter_h' => $a_reporter[0],
                                       'a_reporter_m' => $a_reporter[1]));

}



/**
 * @param array $temps : array(0 => heures, 1 => minutes)
 * @return int : $temps en secondes
 */
function tempstosec($temps)
{
    if (substr($temps[0], 0, 1) == '-')
    {
        return $temps[0]*60 - $temps[1];
    }
    else
    {
        return $temps[0]*60 + $temps[1];
    }
}



/**
 * @param int $temps (en secondes)
 * @return array : array(0 => heures, 1 => minutes)
 */
function tempstoarray($temps)
{
    if ($temps < 0)
    {
        $temps = abs($temps);
        $signe = '-';
    }
    else
    {
        $temps = $temps;
        $signe = '';
    }
    
    $minutes = $temps % 60;
    $heures = ($temps - $minutes) / 60;
    if ($heures < 10)
    {
        $heures = '0'.$heures;
    }
    $heures = $signe.$heures;
    $minutes = abs($minutes);
    if ($minutes < 10)
    {
        $minutes = '0'.$minutes;
    }
    
    return array($heures, $minutes);
}



/**
 * Fonction array_map pour un tableau multidimensionnel
 */
function ArrayMapRecursive($func, $arr)
{
    $newArr = array();
    foreach($arr as $key => $value)
    {
        $newArr[$key] = (is_array($value) ? ArrayMapRecursive($func, $value) : $func($value));
    }
    return $newArr;
}
