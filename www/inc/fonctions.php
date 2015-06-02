<?
// ****************************** FONCTIONS STANDARDS ****************************** //

// ---------------------------------------------------------------------
/* GetAXNLink - Intègre le logo et lien vers AXN						
*/
function GetAXNLink()
{
?>
	<table border="0" cellspacing="0" cellpadding="0" width="60">
		<tr>
			<td><a href="http://www.axn.fr" target="_blank"><img src="www.axn.fr.gif" alt="AXN Informatique Vendôme, prestations informatiques - www.axn.fr" border="0"></a></td>
			<td valign="bottom"><a href="http://www.axn.fr" target="_blank" class="aAXN" title="AXN Informatique Vendôme, prestations informatiques - www.axn.fr">AXN Informatique</a></td>
		</tr>
	</table>
	
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* ERROR - Renvoie un message d'erreur formaté							
		$Text (char): Texte du message d'erreur							
*/
function ERROR($Text, $die = true)
{
	echo "<br><div align=\"center\" class=\"Message\"><img src=\"img/error.gif\" align=\"absmiddle\">&nbsp;ERROR : ".$Text."</div>";
	if ($die === true) exit;
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* RetourCharToBR - Transforme les retour chariot de la BDD				
					en balise <BR> HTML									
		$Text (char): expression à transformer							
*/
function RetourCharToBR($Text)
{
	$CST_retour_char = chr(13).chr(10);
	return str_replace($CST_retour_char, "<br>", $Text);
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* GetPath - Renvoi le chemin relatif du dossier demandé				
		$Dossier (char) : Nom du dossier								
*/
function GetPath($Dossier)
{
	switch ($Dossier)
	{
		case "dyn" 		: return "dyn/"; break;
		case "photos" 	: return "dyn/photos/"; break;
		case "videos" 	: return "dyn/videos/"; break;
		case "diapo" 	: return "dyn/diaporama/"; break;
		default			: ERROR("Le dossier demandé n'existe pas"); break;
	}
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* spacer - intègre une image transparente ("_.gif")					
		$spacer_largeur (int): largeur de l'image						
		$spacer_hauteur (int) : hauteur de l'image						
*/
function spacer($spacer_largeur,$spacer_hauteur)
{
	echo "<img src=\"img/_.gif\" width=\"".$spacer_largeur."\" height=\"".$spacer_hauteur."\" border=\"0\">";
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* dateUStoFR - retourne une date format US à partir d'un date format FR
		$dateUS	(date) : date format US (yyyy/mm/dd)					
*/
function dateUStoFR($dateUS)
{ 
	if(is_null($dateUS) || $dateUS == "") {return "";}
	else{
	$split 	= split("-", $dateUS);
	$annee 	= $split[0];
	$mois 	= $split[1];
	$jour 	= $split[2];
	return $jour."/".$mois."/".$annee;}
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* dateFRtoUS - retourne une date format FR à partir d'un date format US
		$dateFR	(date) : date format FR (dd/mm/aaaa)					
*/
function dateFRtoUS($dateFR)
{ 
	if(is_null($dateFR) || $dateFR == "") {return "";}
	$split 	= split("/", $dateFR);
	$jour 	= $split[0];
	$mois 	= $split[1];
	$annee 	= $split[2];
	return $annee."-".$mois."-".$jour;
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* MSG - Intègre un message												
		$Message(char) : Libellé du message								
		$Type	(char) : Image											
*/
function MSG($Message, $Type)
{
	switch ($Type)
	{
		case "?" : $IMG = "ico_question.gif"; break;
		case "!" : $IMG = "ico_warn.gif"; break;
		case "S" : $IMG = "ico_interdit.gif"; break;
		case "T" : $IMG = "ico_trash.gif"; break;
		default  : $IMG = "ico_info.gif"; break;
	}
?>
		<br><div align="center" class="Message"><img src="img/<?=$IMG;?>" align="absmiddle">&nbsp;<?=$Message;?></div><br>
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* GetRecordCount - Renvoie le nombre d'enregistrements					
		$Table (char): Nom de la table									
		$Where (char): Clause SL WHERE									
*/
function GetRecordCount($Table, $Where)
{
	if ($Where != "") { $Where = " WHERE ".$Where; }
	$query = "SELECT * FROM ".$Table.$Where;
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	return mysql_num_rows($result);
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* GetUnicData - Renvoie une donnée unique. Contraintes :				
				 - SQL ne doit renvoyer qu'1 ligne						
				 - SQL ne doit renvoyer qu'1 champ						
		$Table (char): Nom de la table									
		$Where (char): Clause SL WHERE									
		$Champ (char): Nom du champ à renvoyer							
*/
function GetUnicData($Table, $Where, $Champ)
{
	$query = "SELECT ".$Champ." FROM ".$Table." WHERE ".$Where;
	$result = mysql_query($query) or ERROR(mysql_error());
	
	switch (mysql_num_rows($result))
	{
		case 0 	: 
			//ERROR("Aucune ligne renvoyée");
			return '';
			break;
		case 1	:
			$row = mysql_fetch_row($result);
			return $row[0];
			break;
		default	:
			ERROR("Plusieurs lignes renvoyées");
			break;
	}
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* SetOrderBy - Intègre une entête de colonne avec tris 				
		$URL			(char) : page									
		$champ			(char) : champ de clause ORDER BY				
		$TitreColonne	(char) : Libelle de la colonne					
*/
function SetOrderBy($URL, $champ, $TitreColonne)
{
?>
<table width="100%" border="0" cellspacing="0" cellpadding="0" class="TDListTitre">
	<tr>
		<td width="100%" align="center" class="TDDataListTitre"><?=$TitreColonne;?></td>
		<td class="TDDataListTitre">
			<img src="img/up.gif" onClick="document.getElementById('OrderBy').value='<?=$champ;?> DESC'; document.getElementById('frm').submit();"><br>
			<img src="img/down.gif" onClick="document.getElementById('OrderBy').value='<?=$champ;?>'; document.getElementById('frm').submit();">
		</td>
	</tr>
</table>
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteItemMenuG - Intègre un item de menu gauche						
		$Link	(char) : URL du menu									
		$Texte	(char) : Texte du menu									
*/
function WriteItemMenuG($Link, $Texte, $PageCurr)
{
?>
	<a href="<?=$Link;?>" class="aMenuG"<?if (substr_count($PageCurr, substr ($_SERVER['PHP_SELF'], strrpos($_SERVER['PHP_SELF'], "/") +1))) { echo "style=\"color:#36A828;\""; $ImgFleche = "2"; } else { $ImgFleche = "1"; }?>><img src="img/ico_flecheD<?=$ImgFleche;?>.gif" align="absmiddle" border="0">&nbsp;<?=$Texte;?></a><br>
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteItemMenuG2 - Intègre un item de menu gauche						
		$Img	(char) : Image du menu									
		$Link	(char) : URL du menu									
		$Texte	(char) : Texte du menu									
*/
function WriteItemMenuG2($Img, $Link, $Texte)
{
?>
	<a href="<?=$Link;?>" class="aMenuG"><img src="img/<?=$Img;?>" align="absmiddle" border="0">&nbsp;<?=$Texte;?></a><br>
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteBoxMenuGBegin - Intègre le début de la boite de menu gauche		
		$NumTitre	(int) 	: N° du titre pour l'image					
		$Align		(char) 	: Alignement du tableau						
*/
function WriteBoxMenuGBegin($NumTitre, $Align)
{
?>
						<table border="0" cellspacing="0" cellpadding="0" width="155" align="<?=$Align;?>">
							<tr>
								<td><img src="img/boxMenuG_NO.gif"></td>
								<td background="img/boxMenuG_N.gif"></td>
								<td><img src="img/boxMenuG_NE.gif"></td>
							</tr><tr>
								<td background="img/boxMenuG_O.gif"></td>
								<td bgcolor="#F3F3EF" align="center">
<?
	if ($NumTitre != "")
	{
?>									
									<img src="img/img_titre_<?=$NumTitre;?>.gif"><br>
<?
	}
?>									
									<table width="100%" border="0" cellspacing="0" cellpadding="0">
										<tr>
											<td bgcolor="#F3F3EF">
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteBoxMenuGEnd - Intègre la fin de la boite de menu gauche			
*/
function WriteBoxMenuGEnd()
{
?>
											</td>
										</tr>
									</table>
								</td>
								<td background="img/boxMenuG_E.gif"></td>
							</tr><tr>
								<td><img src="img/boxMenuG_SO.gif"></td>
								<td background="img/boxMenuG_S.gif"></td>
								<td><img src="img/boxMenuG_SE.gif"></td>
							</tr>
						</table>
						<br>
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteBoxDataBegin - Intègre le début de la boite						
		$Titre	(char) 	: Titre de la boite								
		$Align	(char) 	: Alignement du tableau							
*/
function WriteBoxDataBegin($Titre, $Align)
{
?>
			<table border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td align="<?=$Align;?>" class="TDTitreBoxData"><?=$Titre;?></td>
				</tr><tr>
					<td class="TDDataBoxData">
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteBoxDataEnd - Intègre la fin de la boite							
*/
function WriteBoxDataEnd()
{
?>
					</td>
				</tr>
			</table>
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteBox2DataBegin - Intègre le début de la boite					
		$DisplayElementName	(char)	: Nom de l'élément à masquer/afficher
		$Titre				(char) 	: Titre de la boite					
		$Align				(char) 	: Alignement du tableau				
		$Img				(char) 	: Image à afficher					
		$Alt				(char) 	: Info-bulle de l'image				
		$Onclick			(char) 	: Action de l'image					
*/
function WriteBoxData2Begin($DisplayElementName, $Titre, $Align, $Img, $Alt, $Onclick)
{
?>
			<table border="0" cellspacing="0" cellpadding="0" height="100%" width="100%">
				<tr>
					<td align="<?=$Align;?>" class="TDTitreBoxData2" width="100%" style="border-right:none;">
<?
	if ($DisplayElementName != "")
	{
?>
						&nbsp;<img src="img/up.gif" name="updown<?=$DisplayElementName;?>" style="cursor:hand;" alt="Masquer" align="absmiddle" onclick="DisplayIt('<?=$DisplayElementName;?>', 'updown<?=$DisplayElementName;?>')">&nbsp;
<?
	}
?>						
						<?=$Titre;?>
					</td>
					<td class="TDTitreBoxData2" style="border-left:none;">
<?
	if ($Img != "")
	{
?>
						<img src="img/<?=$Img;?>" align="absmiddle" class="imgClick" alt="<?=$Alt;?>" onclick="<?=$Onclick;?>">&nbsp;
<?
	}
	else
	{
		echo "&nbsp;";
	}
?>									
						
					</td>
				</tr><tr>
					<td class="TDDataBoxData2" colspan="2" valign="top">
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteBoxData2End - Intègre la fin de la boite						
*/
function WriteBoxData2End()
{
?>
					</td>
				</tr>
			</table>
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteBoxData3Begin - Intègre le début de la boite					
*/
function WriteBoxData3Begin()
{
?>
			<table border="0" cellspacing="0" cellpadding="0" width="100%">
				<tr>
					<td class="TDDataBoxData3">
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteBoxDataEnd - Intègre la fin de la boite							
*/
function WriteBoxData3End()
{
?>
					</td>
				</tr>
			</table>
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteTitrePage - Intègre le titre de la page							
		$Titre	(char) 	: Titre de la page								
		$Img	(char) 	: Nom de l'image à droite						
*/
function WriteTitrePage($Titre, $Img)
{
?>
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td class="TitrePage" width="100%"><?=$Titre;?></td>
		<td>
<?
	if ($Img != "")
	{
?>									
			<img src="img/<?=$Img;?>" align="absmiddle">
<?
	}
	else { echo "&nbsp;"; }
?>									
		</td>
	</tr><tr>
		<td background="img/bg_titrePage1.gif"><?= spacer(1, 3) ?></td>
		<td background="img/bg_titrePage1.gif"><?= spacer(1, 3) ?></td>
	</tr>
</table>
<br>
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteBTNForm - Intègre les boutons "Enregistrer" et "Annuler"		
				  dans un formulaire									
		$BTNNew			(bit) : bouton "Nouveau" si true				
		$ShortFileName	(char): URL de nouvelle entrée					
*/
function WriteBTNForm($BTNNew, $ShortFileName)
{
?>
<div align="center">
	<input type="submit" name="submit" value="Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
	<input type="reset" name="reset" value="Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
<?
	if ($BTNNew == true)
	{
?>
	<input type="button" name="new" value="Nouveau" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='<?=$ShortFileName;?>'">
<?
	}
?>
</div>
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteBTNFormPop - Intègre les boutons "Enregistrer" et "Annuler"		
					 dans un formulaire pour une fenêtre popup			
		$ShortFileName	(char): URL de nouvelle entrée					
*/
function WriteBTNFormPop($ShortFileName)
{
?>
<div align="center">
	<input type="submit" name="submit" value="  Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
	<input type="reset" name="reset" value="Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';" onclick="self.close()">
</div>
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteBTNForm2Pop - Intègre les boutons "Enregistrer" et "Annuler"	
					 dans un formulaire pour une fenêtre popup			
					 (partie ajout)										
*/
function WriteBTNForm2Pop()
{
?>
<div align="center">
	<input type="submit" name="submitAdd" value="  Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
	<input type="reset" name="reset" value="Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';" onclick="self.close()">
</div>
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* SendMailTache - Envoi un mail pour une demande d'intervention		
		$TblClient			(char) : Table des clients					
		$Log_id_client		(int)  : id_client							
		$date_demande		(char) : Date de la demande d'intervention	
		$Materiel			(char) : Matériel concerné					
		$description_tache	(char) : edscription de la demande			
*/
function SendMailTache($TblClient, $Log_id_client, $date_demande, $Materiel, $description_tache)
{
$client = GetUnicData($TblClient, "id_client = ".$Log_id_client, "raison_sociale");  
	$Message = "
***********************************************
**       EXTRANET DE GESTION DE PARC         **
**                                           **
**       Demande de tâche à réaliser         **
***********************************************


Demande émise le ".date("d/m/Y \à H:m:s")." sur parc.axn.fr

Client        : ".$client."
Téléphone     : ".GetUnicData($TblClient, "id_client = ".$Log_id_client, "tel")."
Date demande  : ".$date_demande."
Matériel      : ".$Materiel."

----------------------------------------------------
Description   : 
----------------------------------------------------
".stripslashes($description_tache)."
----------------------------------------------------

Ce message est envoyé automatiquement par l'extranet parc.axn.fr, merci de ne pas y répondre
";
	$From 		= "parc.axn.fr <info@axn.fr>";
//	$To			= "parc@axn.fr";
	$To			= "pm_propre@axn.fr";
	$headers 	= "From: ".$From."\r\n";
	$Subject	= "parc.axn.fr [".$client. "] Demande de tâche à réaliser (".$titre.".)";
	mail($To, $Subject, $Message, $headers);

}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* SendMailTache2 - Envoi un mail pour une demande d'intervention		
		$Format				(char) : Format du mail (AXN ou client)		
		$MailTo				(char) : Destinataire du mail				
		$TblClient			(char) : Table des clients					
		$TblTache			(char) : Table des demandes d'intervention	
		$Log_id_client		(int)  : identifiant du client				
		$id_tache			(int)  : Identifiant de la demande			
		$Materiel			(char) : Matériel concerné					
		$date_demande		(char) : Date de la demande					
		$demandeur			(char) : Demandeur							
		$Service			(char) : Nom du service						
		$probleme			(char) : Probléme mineur, majeur...			
		$description_tache	(char) : Description de la demande			
*/
function SendMailTache2($Format, $MailTo, $TblClient, $TblTache, $Log_id_client, $id_tache, $Materiel, $date_demande, $demandeur, $demandeur_axn, $titre, $site_geographique, $lieu_intervention, $Service, $probleme, $description_tache,$etat_demande)
{
    $client = GetUnicData($TblClient, "id_client = ".$Log_id_client, "raison_sociale");
	$Message = "
-----------------------------------------------
AXN Informatique
EXTRANET DE GESTION DE PARC
Demande d'intervention
-----------------------------------------------
Demande émise le ".date("d/m/Y \à H:m:s")." sur parc.axn.fr
";
	if (strtoupper($Format) == "AXN")
	{
		$Message .= "
Client        : ".$client."
Téléphone     : ".GetUnicData($TblClient, "id_client = ".$Log_id_client, "tel");
	}
	$Message .= "
Date demande  		: ".$date_demande."
Etat de la demande	: ".$etat_demande."
Titre				: ".$titre."
Matériel      		: ".$Materiel."
Demandeur     		: ".$demandeur."
Demandeur AXN 		: ".$demandeur_axn."
Site géographique	: ".$site_geographique."
Lieu d'intervention	: ".$lieu_intervention."
Service       		: ".$Service."
Problème      		: ".$probleme."

----------------------------------------------------
Description
----------------------------------------------------
".stripslashes($description_tache)."
----------------------------------------------------
";
	
	if (strtoupper($Format) != "AXN")
	{
		$Message .= "\n\nVous devez valider la demande avant qu'elle soit envoyée à AXN Informatique.\n\n";
	}
	
	$Message .= "
Ce message est envoyé automatiquement par l'extranet http://parc.axn.fr, merci de ne pas y répondre.
";

	$From 		= "parc.axn.fr <parc@axn.fr>";
//	$To			= "parc@axn.fr";
//		$To			= "ma_propre@axn.fr";
	$To			= $MailTo;
	$headers 	= "From: ".$From."\r\n";
    
	if ($etat_demande != "") $etat_demande = " : ".$etat_demande;
	$num_inter = GetUnicData("t95_demande_intervention", "id_demande_tache = ".$id_tache, "num_tache_client");
	if ($num_inter != "") $num_inter = " - N° intervention : ".$num_inter;
	$Subject	= "parc.axn.fr [".$client."] Demande d'intervention".$etat_demande.$num_inter." (".$titre.".)";
	mail($To, $Subject, $Message, $headers);

}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteIcoPopAddToListe - Intègre un bouton d'ouverture de popup pour	
							ajouter un item de liste générique			
		$famille	(char): Famille de la donnée à ajouter				
		$ListName	(char): Nom de la liste de choix pour mise à jour	
*/
function WriteIcoPopAddToListe($famille, $ListName)
{
	if ($_SESSION[LogProfil] == "ADM")
	{
?>
&nbsp;<img src="img/ico_plus_on.gif" onMouseOver="this.src='img/ico_plus_over.gif'" onMouseOut="this.src='img/ico_plus_on.gif'" class="ImgClick" alt="Ajouter une donnée dans cette liste" align="absmiddle" onclick="popup('liste_frm_pop.php?famille=<?=$famille;?>&ListName=<?=$ListName;?>', 'pop_AddTo_liste', 'yes', 400, 300, 'yes', 1)">
<?
	}
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* WriteIcoPopAddToCommon - Intègre un bouton d'ouverture de popup pour	
							ajouter un item de donnée commune			
		$PageName	(char): Nom de la page à ouvrir						
*/
function WriteIcoPopAddToCommon($PageName, $Width, $Height)
{
	if ($_SESSION[LogProfil] == "ADM")
	{
?>
&nbsp;<img src="img/ico_plus2_on.gif" onMouseOver="this.src='img/ico_plus2_over.gif'" onMouseOut="this.src='img/ico_plus2_on.gif'" class="ImgClick" alt="Ajouter une donnée dans cette liste" align="absmiddle" onclick="popup('<?=$PageName;?>', 'pop_AddTo_CommonData', 'yes', <?=$Width;?>, <?=$Height;?>, 'yes', 1)">
<?
	}
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* Descript - Intègre un text formaté pour une description				
		$Texte	(char): Texte à intégrer								
*/
function Descript($Texte)
{
?>
<span class="Description"><?=$Texte;?></span>
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* SetDateInput - Intègre la date du jour dans un input date			
					sur double clic										
*/
function SetDateInput()
{
?>
 title="Double-cliquez pour inscrire la date du jour" onDblClick="this.value='<?=date("d/m/Y");?>';"
<?
}
// ---------------------------------------------------------------------


// ---------------------------------------------------------------------
/* getPrintHeader - Renvoi l'entête standard							
					pour les doucuments imprimables						
*/
function getPrintHeader()
{
?>
<table border="0" cellspacing="0" cellpadding="0" align="center" class="PagePrint">
	<tr>
		<td>
			<table _width="90%" align="center" cellspacing="0" cellpadding="0" style="border-bottom:solid 1px Navy;">
				<tr>
					<td><img src="img/logo_print.gif" border="0"></td>
					<td style="color:Navy;font-size:12px;font-family:Verdana, Arial, sans serif;padding-left:10px;" _width="100%">
						<b>Extranet de gestion de parc</b><br>
						parc.axn.fr - info@axn.fr<br>
						<br>
						19 rue Saint Denis<br>
						41800 MONTOIRE SUR LE LOIR<br>
						Tél. 02 54 67 00 10 - Fax 02 54 67 00 70
					</td>
				</tr>
			</table>
			<br>
<?
}
// ---------------------------------------------------------------------

// ---------------------------------------------------------------------
/* getPrintFoother - Renvoi le pied de page standard					
					 pour les doucuments imprimables					
*/
function getPrintFoother()
{
?>
		</td>
	</tr>
</table>
<?
}
// ---------------------------------------------------------------------


function UploadFile($filename, $folder, $nom_fichier_physique) {
	
	if (!copy($_FILES[$filename]["tmp_name"], $folder.$nom_fichier_physique)) {
		die ("Echec de l'upload");
		return false;
	} else {
		return true;
	}
}
// ---------------------------------------------------------------------


// fonction privée de suppression d'image
function private_unlink($folder, $nom_fichier_physique) {
	unlink($folder.$nom_fichier_physique);
}
// /fonction privée de suppression d'image


// ---------------------------------------------------------------------
/* redirect - Redirection javascript									
*/
function redirect($page) {
	if (empty($page)) $page = $_SERVER["PHP_SELF"];
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">self.location.href = "<?php echo $page; ?>"</SCRIPT>
<?php
}
// ---------------------------------------------------------------------


// ---------------------------------------------------------------------
/* [nom_fonction] - [action_fonction]									
		$Param_1	(type) : descriptif paramètre 1						
		$Param_2	(type) : descriptif paramètre 2						
*/
function Nom_Fonction($Param1)
{
	// .../...
}
// ---------------------------------------------------------------------

// formate un titre de doc
function titre_doc($titre) {
	$titre = strtolower($titre);
	$titre = str_replace('&nbsp;',				'-',	$titre);
	$titre = eregi_replace('[àâä]',				'a',	$titre);
	$titre = eregi_replace('[éèêë]',			'e',	$titre);
	$titre = eregi_replace('[îï]',				'i',	$titre);
	$titre = eregi_replace('[ôö]',				'o',	$titre);
	$titre = eregi_replace('[ûü]',				'u',	$titre);
	$titre = eregi_replace('[ç]',				'c',	$titre);
	$titre = eregi_replace('[;/:(|),?«…»]',	'',			$titre);
	$titre = eregi_replace('[ _\'\’]',			'-',	$titre);
	return $titre;
}
// formate un titre de doc

function verif_date_cm($id_cm,$date_intervention){
	if ($id_cm != 0){
		if (getunicdata("t90_contrat_maintenance","id_cm = ".$id_cm,"if(".$date_intervention." BETWEEN date_debut AND date_fin,'1','0')") == '0'){
?>
<script language="JavaScript">
		alert ('La date d\'intervention est en dehors des dates du contrat de maintenance');
</script>
<?
		}
	}
}


function enregistrement_bdd_insert($table, $donnees)
{
    $champs = array_keys($donnees);
    $sql = "INSERT INTO ".$table." (`".implode('`,`', $champs)."`) VALUES('".implode("','", $donnees)."')";
    return mysql_query($sql) or ERROR(mysql_error()."<br><br>".$sql);
}

function enregistrement_bdd_update($table, $donnees, $where)
{
    $sql = "UPDATE ".$table." SET ";
    $sets = array();
    foreach($donnees as $champ => $valeur)
    {
        $sets[] = "`".$champ."` = '".$valeur."'";
    }
    $sql .= implode(', ', $sets);
    $sql .= " WHERE ".$where;
    return mysql_query($sql) or ERROR(mysql_error()."<br><br>".$sql);
}

function multi_explode(array $delimiters,$string)
{
	return explode($delimiters[0],strtr($string,array_combine(array_slice($delimiters,1),array_fill(0,count($delimiters)-1,array_shift($delimiters)))));
}
?>
