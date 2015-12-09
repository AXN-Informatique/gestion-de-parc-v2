<style type="text/css">
.topBoxPrint
{
    font-family         : Verdana, Geneva, Arial, Helvetica, sans-serif;
    font-size           : 12px;
    font-weight         : bold;
    color               : #000080;
    background-color    : #F3F3EF;
    height              : 20px;
    text-align          : center;
    vertical-align      : middle;
    border              : solid 1px #E0AD37;
}

.middleBoxPrint
{
    border-bottom       : solid 1px #E0AD37;
    padding             : 3px;
}

.titreLigneBoxPrint
{
    display             : inline;
    font-weight         : bold;
    text-align          : center;
}
</style>
<?
include_once("inc/config.php");

$id_intervention 	= $_GET["id_intervention"];
$id_demande_tache	= $_GET["id_demande_tache"];

if ($_GET["id_demande_tache"] OR $_GET["id_intervention"])
{
    $nb_piece_jointe_demande = GetUnicData("t95_01_fichiers_joints", "id_demande_tache_fk = '".$id_demande_tache."'"  ,"count(id_fichier)");
    $liste_piece_jointe_demande = GetUnicData("t95_01_fichiers_joints", "id_demande_tache_fk = '".$id_demande_tache."'"  ,"GROUP_CONCAT(CONCAT(nom_fichier, ' (', titre_fichier, ')') SEPARATOR '<br>')");
    if($_GET["id_intervention"] != "")
    {
        $query_inter = "SELECT * FROM ".$TblDemandeInter." INNER JOIN ".$TblIntervention." ON id_demande_tache = id_demande_tache_fk WHERE id_intervention = ".$id_intervention;
        $result_inter = mysql_query($query_inter);
        $date_mail = GetUnicData($TblIntervention, "id_intervention =".$id_intervention, "date_mail");
        $nb_piece_jointe_intervention = GetUnicData("t96_01_fichiers_joints", "id_intervention_fk = '".$id_intervention."'"  ,"count(id_fichier)");
        $liste_piece_jointe_intervention = GetUnicData("t96_01_fichiers_joints", "id_intervention_fk = '".$id_intervention."'"  ,"GROUP_CONCAT(CONCAT(nom_fichier, ' (', titre_fichier, ')') SEPARATOR '<br>')");
 
    }
    else
    {
        $query_inter = "SELECT * FROM ".$TblDemandeInter." WHERE id_demande_tache = ".$id_demande_tache;
        $result_inter = mysql_query($query_inter);
        $date_mail = GetUnicData($TblIntervention, "id_demande_tache_fk =".$id_demande_tache, "max(date_mail)");
    }
    
	if (mysql_num_rows($result_inter) > 0){
		$data = mysql_fetch_array($result_inter);
		$id_demande_tache 			= $data["id_demande_tache"];
		$id_intervention 			= $data["id_intervention"];
		$id_client_fk				= $data["id_client_fk"];
		$num_tache_client			= $data["num_tache_client"];
		$num_intervention_demande	= $data["num_intervention_demande"];
		$id_poste_fk 				= $data["id_poste_fk"];
		$id_imprimante_fk 			= $data["id_imprimante_fk"];
		$id_element_reseau_fk 		= $data["id_element_reseau_fk"];
		$date_demande 				= dateUStoFR($data["date_demande"]);
		$demandeur 					= $data["demandeur"];
		$id_service_fk 				= $data["id_service_fk"];
		$probleme    				= $data["probleme"];
		$description_tache			= $data["description_tache"];
		$sujet     					= $data["sujet"];
		$id_client_logiciel_fk 		= $data["id_client_logiciel_fk"];
		$sujet_install				= $data["sujet_install"];
		$sujet_maintenance			= $data["sujet_maintenance"];
		$sujet_formation			= $data["sujet_formation"];
		$compte_rendu     			= $data["compte_rendu"];
		$date_realisation 			= dateUStoFR($data["date_realisation"]);
		$id_etat_fk 				= $data["id_etat_fk"];
		$temps 						= substr($data["temps_intervention"], 0, 5);
		
		$temps						= str_replace(":", " h ", $temps);
		
		$validation_adm_client		= $data["validation_adm_client"];
		$num_affaire				= $data["num_affaire"];
		$pieces_vente				= $data["pieces_vente"];
		$lieu_intervention			= $data["lieu_intervention"];
		$site_geographique			= $data["site_geographique"];
		$titre						= $data["titre"];
		$demandeur_axn				= $data["demandeur_axn"];
		
		$MsgErr = "";
		
		$SousTitreRubDemande		= " Demande d'intervention N°".$num_tache_client." - ".strtoupper(GetUnicData($TblClient, "id_client = ".$id_client_fk, "raison_sociale"));
		$SousTitreRubIntervention	= " Compte-rendu d'intervention  N°".$num_tache_client." - ".$num_intervention_demande;
	}
}else{
	$SousTitreRubDemande 		= " Demande d'intervention N° <img src='img/_.gif' width='30' height='1'>- Client : ";
	$SousTitreRubIntervention	= " Compte-rendu d'intervention ";
	$description_tache 			= "&nbsp;";
	$compte_rendu				= "&nbsp;";
}

//$FormSeparator = "<tr><td colspan=\"10\" style=\"border-top:solid 1px #E0AD37;\"><img src=\"img/_.gif\" /></td></tr>";

function Checkbox($OnOff) {
    if ($OnOff == 'on')
    {
	    echo "<img src=\"img/ico_coche_on.gif\" align=\"absmiddle\" />";
    }
    else
    {
        echo "<img src=\"img/ico_coche_off.gif\" align=\"absmiddle\" />";
    }
}
?>
		
			<page backtop="25mm" backbottom="20mm">
				<page_header>
					<img src="img/logo_print.gif" border="0" style="float:left;" height="60px;" />
					<span style="color:grey;"><strong>Extranet de gestion de parc</strong> - parc.axn.fr<br /><br /><?php echo strtoupper($SousTitreRubDemande); ?></span>
				</page_header>
				<page_footer>
					<table style="width: 100%; border:none;color:grey;">
						<tr>
							<td style="text-align:left;width: 50%">
								AXN Informatique<br />
								19 rue Saint Denis - 41800 MONTOIRE SUR LE LOIR<br />
								Tél. 02 54 67 00 10 - Fax 02 54 67 00 70 - info@axn.fr
							</td>
							<?php if (isset($pdf) AND $pdf === true) { ?>
								<td style="text-align:right;width:50%;vertical-align:bottom;">Page [[page_cu]]/[[page_nb]]</td>
							<?php } ?>
						</tr>
					</table>
				</page_footer>
		
            
                        
            <div class="topBoxPrint"><?php echo strtoupper($SousTitreRubDemande); ?></div>
            <div class="middleBoxPrint">
                <div class="titreLigneBoxPrint" style="width:20%;text-align:left;">Titre :</div>
                <div style="width:auto;"><?php echo $titre; ?></div>
            </div>
            <div class="middleBoxPrint">
                <div class="titreLigneBoxPrint" style="width:20%;text-align:left;">Matériel concerné :</div>
                <div style="width:auto;">
                   <? if ((is_null($id_poste_fk) && is_null($id_imprimante_fk) && is_null($id_element_reseau_fk)) && $id_demande_tache != "") { ?>
    				   <?Checkbox("on");?> Parc en général
    			   <? } if (!is_null($id_poste_fk)) { ?>
    				   <?Checkbox("on");?> Poste
    				   <span style="padding-left:20px;padding-right:10px;"><b> Nom : </b></span>
    				   <span>
                 <? echo GetUnicData($TblPoste, "id_poste = ".$id_poste_fk, "nom_poste");?>
                 &nbsp;&nbsp;
                 <? echo GetUnicData($TblPosteUser ." t0302 INNER JOIN ". $TblUser ." t02 ON t02.id_utilisateur = t0302.id_utilisateur_fk", "t0302.id_poste_fk = ".$id_poste_fk, "GROUP_CONCAT(CONCAT(nom, ' ', IFNULL(prenom, '')) SEPARATOR ';')"); ?>
               </span>
                   <? }	if (!is_null($id_imprimante_fk)) { ?>
    				   <? Checkbox("on");?> Imprimante
    				   <span style="padding-left:20px;padding-right:10px;"><b> Nom : </b></span>
    				   <span> <? echo GetUnicData($TblCLTImprim, "id_imprimante = ".$id_imprimante_fk, "nom_imprimante");?></span>
    			  <? } if (!is_null($id_element_reseau_fk)) { ?>
    				   <? Checkbox("on");?> Élement réseau
    				   <span style="padding-left:20px;padding-right:10px;"><b> Nom : </b></span>
    				   <span> <? echo GetUnicData($TblElementReseau, "id_element_reseau = ".$id_element_reseau_fk, "libelle_element");?></span>
    			  <? } ?>
               </div>
            </div>
            <div class="middleBoxPrint">
               <div class="titreLigneBoxPrint" style="width:20%;text-align:left;">Date demande :</div>
               <div style="display:inline;width:20%;"><?php echo $date_demande; ?></div>
               <div class="titreLigneBoxPrint" style="width:20%;text-align:right;padding-right:2px;">Site géographique :</div>
               <div style="width:auto;">&nbsp;<?php echo $site_geographique; ?></div>
               <div class="titreLigneBoxPrint" style="width:20%;text-align:left;">Service :</div>
               <div style="display:inline;width:20%;"><?php if (!is_null($id_service_fk)) echo GetUnicData($TblService, "id_service = ".$id_service_fk, "nom_service"); ?></div>
               <div class="titreLigneBoxPrint" style="width:20%;text-align:right;padding-right:2px;">Lieu d'intervention :</div>
               <div style="width:auto;">&nbsp;<?php echo $lieu_intervention; ?></div>
               <div class="titreLigneBoxPrint" style="width:20%;text-align:left;">Demandeur :</div>
               <div style="display:inline;width:20%;"><?php echo $demandeur; ?></div>
               <div class="titreLigneBoxPrint" style="width:20%;text-align:right;padding-right:2px;">Demandeur AXN :</div>
               <div style="width:auto;">&nbsp;<?php echo $demandeur_axn; ?></div>
           </div>
           <div class="middleBoxPrint">
               <div class="titreLigneBoxPrint" style="width:20%;text-align:left;">Problème :</div>
               <div style="width:auto;">
                   <? if ($probleme == "Mineur" || $id_demande_tache == "") { Checkbox("on"); ?> Mineur<?php } ?>
				   <? if ($probleme == "Majeur") { Checkbox("on"); ?> Majeur<?php } ?>
				   <? if ($probleme == "Bloquant") { Checkbox("on"); ?> Bloquant<?php } ?>
				   <? if ($probleme == "Préventif") { Checkbox("on"); ?> Préventif<?php } ?>
               </div>
           </div>
           <p class="middleBoxPrint"><?php echo nl2br($description_tache); ?></p>
           <div class="middleBoxPrint" style="border-top:solid 1px #E0AD37;"> 
                <div class="titreLigneBoxPrint" style="width:20%;text-align:left;">État :</div>
                <div style="width:auto;font-size:16px;text-align:center;font-weight:bold;"><? if (!is_null($id_etat_fk)) echo GetUnicData($TblListe, "id_liste = ".$id_etat_fk, "libelle"); ?></div>
           </div>
           <div class="middleBoxPrint">
              <?php if ($nb_piece_jointe_demande == 0) : ?>
                <div class="titreLigneBoxPrint" style="width:20%;text-align:left;">Pièce jointe :</div>
                <div style="display:inline;width:auto;">Aucune pièce jointe.</div>
              <?php else : ?>
                <div class="titreLigneBoxPrint" style="width:20%;text-align:left;"> <?php echo $nb_piece_jointe_demande; ?> pièce<?php echo ($nb_piece_jointe_demande >1 ? "s" : ""); ?> jointe<?php echo ($nb_piece_jointe_demande >1 ? "s" : ""); ?> :</div>
                <div style="display:inline;width:auto;"><?php echo $liste_piece_jointe_demande; ?></div>
              <?php endif; ?>
          </div>
           
           <div class="middleBoxPrint">
                <div class="titreLigneBoxPrint" style="width:20%;text-align:left;">Accord client :</div>
                <div style="display:inline;width:auto;">
                    <?php if (isset($envoi_mail)) { ?>Fiche envoyée par e-mail le <?php echo date('d/m/Y').'.'; }
                          elseif ($date_mail == '0000-00-00' || !isset($date_mail)) { ?>Fiche jamais envoyée par e-mail.<?php }
                          else { ?>Fiche envoyée par e-mail le <?php echo dateUStoFR($date_mail).'.'; } ?>
                </div>
          </div>
           

           <br /><br /><br />
<?
////////////////                               COMPTES RENDUS 					////////////////
        if ($_GET["id_intervention"] != "")
        {
            $query_cr = "SELECT * FROM ".$TblIntervention." LEFT JOIN ".$TblDemandeInter." ON id_demande_tache = id_demande_tache_fk WHERE id_intervention = ".$id_intervention." ORDER BY date_realisation ASC";
            $result_cr = mysql_query($query_cr);
        }
        else
        {
            $query_cr = "SELECT * FROM ".$TblIntervention." INNER JOIN ".$TblDemandeInter." ON id_demande_tache = id_demande_tache_fk WHERE id_demande_tache = ".$id_demande_tache." ORDER BY date_realisation ASC";
            $result_cr = mysql_query($query_cr);
        }
        
		while ($data_cr = mysql_fetch_array($result_cr)){
			$id_demande_tache 			= $data_cr["id_demande_tache"];
			$id_intervention 			= $data_cr["id_intervention"];
			$id_client_fk				= $data_cr["id_client_fk"];
			$num_tache_client			= $data_cr["num_tache_client"];
			$num_intervention_demande	= $data_cr["num_intervention_demande"];
			$id_poste_fk 				= $data_cr["id_poste_fk"];
			$id_imprimante_fk 			= $data_cr["id_imprimante_fk"];
			$id_element_reseau_fk 		= $data_cr["id_element_reseau_fk"];
			$date_demande 				= dateUStoFR($data_cr["date_demande"]);
			$demandeur 					= $data_cr["demandeur"];
			$id_service_fk 				= $data_cr["id_service_fk"];
			$probleme    				= $data_cr["probleme"];
			$description_tache			= $data_cr["description_tache"];
			$sujet     					= $data_cr["sujet"];
			$id_client_logiciel_fk 		= $data_cr["id_client_logiciel_fk"];
			$sujet_install				= $data_cr["sujet_install"];
			$sujet_maintenance			= $data_cr["sujet_maintenance"];
			$sujet_formation			= $data_cr["sujet_formation"];
			$compte_rendu     			= $data_cr["compte_rendu"];
			$date_realisation 			= dateUStoFR($data_cr["date_realisation"]);
			$id_etat_fk 				= $data_cr["id_etat_fk"];
			
			if (substr($data_cr["temps_intervention"], 0, 1) == "-"){
				$temps 						= substr($data_cr["temps_intervention"], 0, 6);
			}else{
				$temps 						= substr($data_cr["temps_intervention"], 0, 5);
			}
			
			$temps						= str_replace(":", " h ", $temps);
			$temps_trajet 				= substr($data_cr["temps_trajet"], 0, 5);
			$temps_trajet				= str_replace(":", "h", $temps_trajet);
			
			$validation_adm_client		= $data_cr["validation_adm_client"];
			$num_affaire				= $data_cr["num_affaire"];
			$pieces_vente				= $data_cr["pieces_vente"];
			$lieu_intervention			= $data_cr["lieu_intervention"];
			$site_geographique			= $data_cr["site_geographique"];
			$titre						= $data_cr["titre"];
			$demandeur_axn				= $data_cr["demandeur_axn"];
      
      $nb_piece_jointe_intervention = GetUnicData("t96_01_fichiers_joints", "id_intervention_fk = '".$id_intervention."'"  ,"count(id_fichier)");
      $liste_piece_jointe_intervention = GetUnicData("t96_01_fichiers_joints", "id_intervention_fk = '".$id_intervention."'"  ,"GROUP_CONCAT(CONCAT(nom_fichier, ' (', titre_fichier, ')') SEPARATOR '<br>')");

			
			$SousTitreRubIntervention	= " Compte-rendu d'intervention  N°".$num_tache_client." - ".$num_intervention_demande;
			
			$MsgErr = "";
			
			$max_id_intervention = max($max_id_intervention, $id_intervention);
?>
			
			<div class="topBoxPrint"><?php echo strtoupper($SousTitreRubIntervention); ?></div>
            <div class="middleBoxPrint">
                 <div class="titreLigneBoxPrint" style="width:20%;text-align:left;">Date d'intervention :</div>
                 <div style="width:auto;"><?php echo $date_realisation; ?></div>
                 <div class="titreLigneBoxPrint" style="width:20%;text-align:left;">N° d'affaire :</div>
                 <div style="width:auto;"><?php echo $num_affaire; ?></div>
                 <div class="titreLigneBoxPrint" style="width:20%;text-align:left;">Intervenant(s) :</div>
                 <div style="width:auto;"><? if ($id_intervention != "") {
                         $query = "SELECT * FROM ".$TblIntervenant." LEFT JOIN ".$TblInterTache." ON id_intervenant_fk = id_intervenant WHERE id_intervention_fk = ".$id_intervention." ORDER BY nom, prenom";
                         $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
                         while ($data = mysql_fetch_array($result))
                         {
                            echo $data["prenom"]." ".strtoupper($data["nom"])."<br />";
                         }
                     }
                     ?>
                </div>
            </div>
            <p class="middleBoxPrint"><?php echo nl2br($compte_rendu);?></p>
            <div class="middleBoxPrint" style="border-top:solid 1px #E0AD37;">
                <div class="titreLigneBoxPrint" style="width:30%;text-align:left;">Sujet de l'intervention :</div>
                <div style="display:inline;width:auto;">
                    <? if ($sujet == "Matériel") { Checkbox("on"); ?> Matériel<?php } ?>
                    <? if ($sujet_install == 1) { Checkbox("on"); ?> Installation<?php } ?>
				    <? if ($sujet == "Réseau") { Checkbox("on"); ?> Réseau<?php } ?>
				    <? if ($sujet_maintenance == 1) { Checkbox("on"); ?> Maintenance<?php } ?>
					<? if ($sujet == "Logiciel") { Checkbox("on"); ?> Logiciel
                        <? if (!is_null($id_client_logiciel_fk)) {
                            $query = "SELECT libelle, nom_logiciel, id_client_logiciel FROM ".$TblCLTLogiciel." LEFT JOIN ".$TblLogiciel." ON id_logiciel = id_logiciel_fk LEFT JOIN ".$TblListe." ON id_liste = id_editeur_fk ".$SQL_WhereClient." ORDER BY libelle";
                            $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
                            while ($data = mysql_fetch_array($result))
                            {
                               if ($data["id_client_logiciel"] == $id_client_logiciel_fk) { echo " : ".$data["libelle"]." ".$data["nom_logiciel"]; }
                            }
                       } ?>
                    <?php } ?>
					<? if ($sujet_formation == 1) { Checkbox("on"); ?> Formation<?php } ?>
					<? if ($sujet == "Utilisateur") { Checkbox("on"); ?> Utilisateur<?php } ?>
				</div>
            </div>
            <div class="middleBoxPrint">
                <div class="titreLigneBoxPrint" style="width:30%;height:30px;text-align:left;">Pièce(s) de vente associée(s) :</div>
                <div style="width:auto;"><?php echo $pieces_vente; ?></div>
            </div>
           <div class="middleBoxPrint">
              <?php if ($nb_piece_jointe_intervention == 0) : ?>
                <div class="titreLigneBoxPrint" style="width:20%;text-align:left;">Pièce jointe :</div>
                <div style="display:inline;width:auto;">Aucune pièce jointe.</div>
              <?php else : ?>
                <div class="titreLigneBoxPrint" style="width:20%;text-align:left;"> <?php echo $nb_piece_jointe_intervention; ?> pièce<?php echo ($nb_piece_jointe_intervention >1 ? "s" : ""); ?> jointe<?php echo ($nb_piece_jointe_intervention >1 ? "s" : ""); ?> :</div>
                <div style="display:inline;width:auto;"><?php echo $liste_piece_jointe_intervention; ?></div>
              <?php endif; ?>
          </div>
            <div class="middleBoxPrint">
                <div class="titreLigneBoxPrint" style="width:80%;text-align:left;">Suite à donner :</div>
                <div style="width:auto;text-align:center;">
					<span style="font-weight:bold;">Temps passé :</span><br /><br />
					<span style="font-size:16px;"><?php echo $temps; ?></span><br />
					<span style="font-size:9px;">dont <?php echo $temps_trajet; ?> de trajet</span>
				</div>
            </div>
            
            
			<br />
<?php
        }
////////////////                            FIN COMPTES RENDUS 					////////////////
?>
			
        </page>