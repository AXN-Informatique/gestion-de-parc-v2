<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";
include "class/email.class.php";

WriteTitrePage("Envoi par e-mail de la fiche d'intervention", "img_titre_tache.gif");

// On annule, on renvoie à la page précédente et on envoi pas l'e-mail
if ($_POST["reset"] != "")
{
   redirect('clt_tache.php?'.$_SERVER['QUERY_STRING']);
}

// validation du formulaire
if ($_POST["envoi-mail"] != "")
{
    $envoi_mail = 1; // Nécessaire pour ne pas afficher le pdf dans le navigateur
    include("clt_tache_pdf.php");
    
    // Création du mail
    $email = new Email();
    
	// On explode le champ texte (gère les "NOM Prénom <adresse@mail.fr>")
    $destinataires = array();
	foreach (multi_explode(array(',', ', ', ';', '; '), $_POST['destinataire']) as $destinataire)
	{
		$debut = stripos($destinataire, '<');
		$fin = stripos($destinataire, '>');
		if ($debut !== FALSE AND $fin !== FALSE)
		{
			$mail = substr($destinataire, $debut+1, $fin-$debut-1);
			$nom = str_replace('<'.$mail.'>', '', $destinataire);
			$destinataires[] = array('mail' => $mail, 'nom' => $nom);
		}
		else
		{
			$destinataires[] = $destinataire;
		}
	}
	
	// On ajoute les destinataires
    foreach ($destinataires as $destinataire)
    {
		if (is_array($destinataire))
		{
			$email->addrecipient($destinataire['mail'], $destinataire['nom']);
		}
		else
		{
			$email->addrecipient($destinataire);
		}
    }
	// On envoi un unique e-mail
	$email->setEnvoiUniqueForMultipleRecipients(true);
	
	// On ajoute l'expéditeur (gère les "NOM Prénom <adresse@mail.fr>")
	$debut = stripos($_POST['expediteur'], '<');
	$fin = stripos($_POST['expediteur'], '>');
	if ($debut !== FALSE AND $fin !== FALSE)
	{
			$mail = substr($_POST['expediteur'], $debut+1, $fin-$debut-1);
			$nom = str_replace('<'.$mail.'>', '', $_POST['expediteur']);
			$email->addfrom($mail, '[AXN] - '.$nom);
	}
	else
	{
		$email->addfrom($_POST['expediteur']);
	}
	
	// On ajoute en Cci l'expéditeur si la case est cochée
	if ($_POST['envoyer-expediteur'] == 1)
	{
		if ($debut !== FALSE AND $fin !== FALSE)
		{
				$mail = substr($_POST['expediteur'], $debut+1, $fin-$debut-1);
				$nom = str_replace('<'.$mail.'>', '', $_POST['expediteur']);
				$email->addbcc($mail, $nom);
		}
		else
		{
			$email->addbcc($_POST['expediteur']);
		}
	}
	
	// On ajoute le sujet, le message et la pièce jointe
    $email->addsubject(stripslashes(utf8_encode($_POST['objet'])));
    $email->setText(stripslashes(utf8_encode($_POST['message'])));
    $email->addbinattachement($titre_pdf, $html2pdf->Output($titre_pdf, 'S'));
    // Joindre les fichiers joints selon case à cocher
    foreach($_POST as $post => $valeur ){
        if (substr($post, 0, strlen('intervention-file-')) === 'intervention-file-'){
            // joindre le fichier
			$sql_file = "SELECT nom_fichier FROM ".$TblIntervention_file." WHERE id_fichier = '".$valeur."'";
			$result_file = mysql_query($sql_file);
			if (mysql_num_rows($result_file) > 0) {
				$titre_fichier = mysql_result($result_file, 0, "nom_fichier");			
				$path_parts = pathinfo($titre_fichier);
				$extension = $path_parts["extension"];
				$fichier = PATH_INTERVENTION_FICHIER.$valeur.'.'.$extension;
				$handle = fopen($fichier, "rb");
				$contents = stream_get_contents($handle);
				fclose($handle);
				$email->addbinattachement($titre_fichier, $contents); // en bin pour renommer le fichier
			}
        }
    }	
	// On envoie le mail
    $email->sendmail(true);
    
	// On enregistre l'historique du mail dans la base de données
    if($_GET["id_intervention"] != "")
    {
        $query = "UPDATE ".$TblIntervention." SET date_mail = CURDATE(), destinataires_mail = '".$_POST['destinataire']."' WHERE id_intervention = ".(int) $_GET["id_intervention"];
        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    }
    else
    {
        $query = "UPDATE ".$TblIntervention." SET date_mail = CURDATE(), destinataires_mail = '".$_POST['destinataire']."' WHERE id_demande_tache_fk = ".(int) $_GET["id_demande_tache"]." AND id_intervention <= ".(int) $max_id_intervention;
        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    }
    
   redirect('clt_tache.php?'.$_SERVER['QUERY_STRING']);
}

if (!empty($_SESSION["Log_login"]) && $LogProfil == "ADM")
{
    $id_intervention 	= (int) $_GET["id_intervention"];
    $id_demande_tache	= (int) $_GET["id_demande_tache"];
    
    if($_GET["id_intervention"] != "")
    {
        $query_inter = "SELECT * FROM ".$TblDemandeInter." INNER JOIN ".$TblIntervention." ON id_demande_tache = id_demande_tache_fk WHERE id_intervention = ".$id_intervention;
        $result_inter = mysql_query($query_inter);
        // fichiers joints au compte-rendu
        $query_fichier_joint = "SELECT * FROM ".$TblIntervention_file." WHERE id_intervention_fk = '".$id_intervention."'";
        $result_query_fichier_joint = mysql_query($query_fichier_joint);
    }
    else
    {
        $query_inter = "SELECT * FROM ".$TblDemandeInter." WHERE id_demande_tache = ".$id_demande_tache;
        $result_inter = mysql_query($query_inter);
        // fichiers joints aux compte-rendu de la demande
        $query_fichier_joint = "SELECT * FROM ".$TblIntervention_file." WHERE id_intervention_fk IN (SELECT id_intervention FROM ".$TblIntervention." WHERE id_demande_tache_fk = '".$id_demande_tache."'";
        $result_query_fichier_joint = mysql_query($query_fichier_joint);
    }
    
    if (mysql_num_rows($result_inter) > 0){
        $data = mysql_fetch_array($result_inter);
        $id_demande_tache 			= $data["id_demande_tache"];
        $id_intervention 			= $data["id_intervention"];
        $id_client_fk				= $data["id_client_fk"];
        $num_tache_client			= $data["num_tache_client"];
        $titre_tache                = ($data["titre"] ? ' ('.$data["titre"].')' : "");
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
    }
    
    $query = "SELECT valeur FROM ".$TblParametres." WHERE code = 'message_mail_envoi_fiche_intervention'";
    $resultat = mysql_query($query) or ERROR(mysql_error());
    $row = mysql_fetch_row($resultat);
    $message_mail_envoi_fiche_intervention = $row[0];
    
    if ($_GET["id_intervention"] != "")
    {
        $titre_pdf = 'fiche-intervention-'.$num_tache_client.'-'.$num_intervention_demande.'.pdf';
    }
    else
    {
        $titre_pdf = 'fiche-intervention-'.$num_tache_client.'.pdf';
    }
	
	$query = "SELECT nom, prenom, mail FROM ".$TblIntervenant." WHERE id_intervenant = '".$_SESSION["Id_Intervenant"]."'";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$intervenant = mysql_fetch_array($result);
?>
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0" _style="border:solid 1px Red;">
    <tr>
        <td>
            <? WriteBoxData2Begin("", "Envoi par e-mail de la fiche d'intervention", "", "", "Envoi par e-mail de la fiche d'intervention"); ?>
            <form action="" method="post" name="envoi-mail">
                <table width="100%" border="0" cellspacing="02" cellpadding="0">
                    <tr>
                        <td class="TDFormTitre" valign="top" width="150px">Expéditeur :</td>
                        <td class="TDFormData">
                            <input type="text" name="expediteur" id="expediteur" size="40" value="<?php if ($intervenant['mail'] != null) { echo $intervenant['prenom']." ".strtoupper($intervenant['nom'])." <".$intervenant['mail'].">"; } ?>" />
							<input type="checkbox" id="envoyer-expediteur" name="envoyer-expediteur" value="1" /> <label for="envoyer-expediteur">Envoyer en Cci à l'expéditeur</label>
						</td>
                    <tr>
                        <td class="TDFormTitre" valign="top">Destinataire(s) :</td>
                        <td class="TDFormData">
                            <select onchange="ajouter_mail(this)">
                                <option value="choisir" name="choisir" disabled="disabled" selected="selected">Choisissez le(s) destinataire(s)</option>
                                <?php
                                $query = "SELECT nom, prenom, adresse_mail FROM ".$TblUser.$SQL_WhereClient." AND t02_actif = 1 AND adresse_mail != '' ORDER BY nom, prenom ASC";
                                $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
                                while ($data = mysql_fetch_array($result)) { ?>
                                    <option value="<?php echo $data['prenom']." ".strtoupper($data['nom'])." <".$data['adresse_mail'].">"; ?>"><?php echo strtoupper($data['nom'])." ".$data['prenom']." - ".$data['adresse_mail']; ?></option>
                                <?php } ?>
                            </select>
							<br />
							<textarea name="destinataire" id="destinataire" rows="2" cols="60"></textarea>
							<br />
							<span class="TDFormData" style="color:grey;">Le séparateur des destinataires est la virgule (,) et/ou le point-virgule (;)</span><br />
							<span class="TDFormData" style="color:grey;">Exemple de syntaxe : Prénom Nom &lt;adresse e-mail&gt;</span><br /><br />
                        </td>
                    </tr>
                    <tr>
                        <td class="TDFormTitre" valign="top">Objet :</td>
                        <td class="TDFormData">
                            <?php if ($_GET["id_intervention"] != "") { ?>
                                <input type="text" name="objet" id="objet" size="70" value="<?php echo strtoupper(GetUnicData($TblClient, "id_client = ".$id_client_fk, "raison_sociale"))." - Fiche d'intervention n°".$num_tache_client."-".$num_intervention_demande.$titre_tache; ?>" />
                            <?php } else { ?>
                                <input type="text" name="objet" id="objet" size="70" value="<?php echo strtoupper(GetUnicData($TblClient, "id_client = ".$id_client_fk, "raison_sociale"))." - Fiche d'intervention n°".$num_tache_client.$titre_tache; ?>" />
                            <?php } ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="TDFormTitre" valign="top">Message :</td>
                        <td class="TDFormData">
                            <textarea name="message" id="message" rows="15" cols="60"><?php echo $message_mail_envoi_fiche_intervention; ?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <td class="TDFormTitre" valign="top">Pièce(s) jointe(s) :</td>
                        <td class="TDFormData">
                            <a href="clt_tache_pdf.php?<?php echo $_SERVER['QUERY_STRING']; ?>" target="_blank"><img src="img/icone_pdf.gif" alt="PDF" border="0" height="15px" style="vertical-align:top;margin-right:5px;" /><?php echo $titre_pdf; ?></a>
                            <?php if (mysql_num_rows($result_query_fichier_joint) > 0) :?>
                                <br>
                                <?php while ($data_file = mysql_fetch_array($result_query_fichier_joint)) : ?>
                                    <br>
                                    <input type="checkbox" name="intervention-file-<?php echo $data_file['id_fichier']; ?>" value="<?php echo $data_file['id_fichier']; ?>" checked> <a href="clt_tache_fichier_telechargement.php?fichier_attache_a=intervention&id_intervention=<?php echo $data_file['id_intervention_fk']; ?>&id_fichier=<?php echo $data_file['id_fichier']; ?>" target="_blank"><?php echo $data_file['nom_fichier']; ?></a>
                                <?php endwhile; ?>
                            <?php endif; ?>
                    </tr>
                    <tr>
                        <td colspan="2" align="center">
                            <br />
                            <input type="submit" name="envoi-mail" value="Envoyer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';" />
							<input type="submit" name="reset" value="Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
						</td>
                    </tr>
               </table>
            </form>
            <?php WriteBoxData2End(); ?>
        </td>
    </tr>
</table>
<script type="text/javascript">
function ajouter_mail(element)
{
	if (document.getElementById("destinataire").value == "")
	{
		document.getElementById("destinataire").value = element.options[element.selectedIndex].value;
	}
	else
	{
		var value = document.getElementById("destinataire").value;
		if (value.indexOf(element.options[element.selectedIndex].value) < 0) // L'adresse n'est pas déjà dans le champ
		{
			  document.getElementById("destinataire").value = value + ', ' + element.options[element.selectedIndex].value;
		}
	}
	element.options['choisir'].selected = true;
}
</script>

<?php
}

include "inc/bas.php";
?>
