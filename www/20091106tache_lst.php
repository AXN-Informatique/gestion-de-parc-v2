<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

/* 																											  
			Si on se trouve sur les CM, verification que les utilisateurs n'accède bien qu'à leurs CM		  
																											*/
if ($_GET["id_cm"] && $LogProfil != "ADM"){
	if (getrecordcount($TblCM, "id_client_fk =".$Log_id_client." AND id_cm=".$_GET["id_cm"])==0){
?>
<script language="JavaScript">
	window.location.replace("index.php");
</script>
<?
	}
}
/* 																											  
			Si on se trouve sur les CM, verification que les utilisateurs n'accède bien qu'à leurs CM		  
																											*/

$id_cm = $_GET["id_cm"];
$date_debut = $_GET["date_debut"];
$date_fin = $_GET["date_fin"];
$date_fr = $_GET["date_fr"];

if ($_POST["submit"] != ""){
	foreach ($_POST as $key => $value){
		if (strpos($key,"mois_") !== false){
			$num_controle = substr($key,strrpos($key,"_")+1);
			if (getrecordcount($TblHistoriqueSolde,"id_cm_fk =".$_GET["id_cm"]." AND annee_mois='".$value."'") == 0){
				$query = 	"INSERT INTO ".$TblHistoriqueSolde."
							(`id_cm_fk`,`excedent_facture`,`commentaire_excedent`,`valide_excedent`,`annee_mois`)
							VALUES
							(".$_GET["id_cm"].", '".$_POST["excedent_h_".$num_controle].":".$_POST["excedent_m_".$num_controle]."', '".$_POST["commentaire_excedent_".$num_controle]."', '".$_POST["valid_excedent_".$num_controle]."', '".$value."');";
				mysql_query ($query);
			}else{
				$query =	"UPDATE ".$TblHistoriqueSolde." SET
							excedent_facture 	= '".$_POST["excedent_h_".$num_controle].":".$_POST["excedent_m_".$num_controle]."',
							commentaire_excedent = '".$_POST["commentaire_excedent_".$num_controle]."',
							valide_excedent 	= '".$_POST["valid_excedent_".$num_controle]."'
							WHERE id_cm_fk =".$_GET["id_cm"]." AND annee_mois='".$value."'";
			mysql_query ($query);
			}
		}
	}
}
WriteTitrePage("Détail du contrat de maintenance", "");

	$query_cm = "SELECT * FROM ".$TblCM." WHERE id_cm = ".$_GET["id_cm"];
	$result_cm = mysql_query($query_cm);
	if (mysql_num_rows($result_cm) > 0){
		$data = mysql_fetch_array($result_cm);
		$id_client_fk_cm			= $data["id_client_fk"];
		$mode_facturation			= getunicdata($TblListe,"id_liste = ".$data["paiement"],"libelle");
		$periodicite				= getunicdata($TblListe,"id_liste = ".$data["periodicite"],"libelle");
		$num_cm_cm					= $data["num_cm"];
		$date_debut_cm				= dateUStoFR($data["date_debut"]);
		$date_fin_cm				= dateUStoFR($data["date_fin"]);
		$quantite_cm				= $data["quantite"];
		$quantite_H 				= strtok($quantite_cm,":");
		$quantite_M 				= strtok(":");
		$excedent_autorise_cm		= $data["excedent_autorise"];
		$excedent_autorise_H		= strtok($excedent_autorise_cm,":");
		$excedent_autorise_M		= strtok(":");
		$netviewer					= ($data["telemaintenance"] == 1) ? "Oui" : "Non";
	}		
?>
<table border="0" width="95%" cellspacing="0" cellpadding="0" align="center">
	<tr>
		<td>
<?
			WriteBoxData2Begin("resume_contrat", "&nbsp;Résumé" , "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="01" id="resume_contrat">
					<tr class="TDDataListTitre">
						<td>Client</td>
						<td>N° contrat</td>
						<td>Date début</td>
						<td>Date fin</td>
						<td>Quota mensuel</td>
						<td>Excédent autorisé</td>
						<td>Mode facturation</td>
						<td>Périodicité</td>
						<td>NTRSupport®</td>
					</tr><tr class="TDDataList1">
						<td><?php echo getunicdata($TblClient,'id_client='.$id_client_fk_cm,'raison_sociale');?></td>
						<td align="center"><?php echo $num_cm_cm;?></td>
						<td><?php echo $date_debut_cm;?></td>
						<td><?php echo $date_fin_cm;?></td>
						<td align="center"><?php echo $quantite_H.":".$quantite_M;?></td>
						<td align="center"><input type="hidden" id="excedent_autorise" value="<?php echo (($excedent_autorise_H*60)+$excedent_autorise_M);?>"><?php echo $excedent_autorise_H.":".$excedent_autorise_M;?></td>
						<td align="center"><?php echo $mode_facturation;?></td>
						<td align="center"><?php echo $periodicite;?></td>
						<td align="center"><?php echo $netviewer;?></td>
					</tr>
				</table>
<?
			WriteBoxData2End();
?>

		</td>
	</tr>
</table>
<br>
<?
if($date_debut != "" && $date_fin != ""){
?>
<table border="0" width="95%" cellspacing="0" cellpadding="0" align="center">
	<tr>
		<td>
<?
	$export_pdf = "<span style='padding-left:475px;'><a href='contrat_maintenance_pdf.php?id_contrat=".$id_cm."&mois=".$date_fr."' target='_blank'><img src='img/icone_pdf.gif' border='0' align='absmiddle'>&nbsp;Suivi du contrat</a></span>";
			WriteBoxData2Begin("detail_mois", "&nbsp;Détail mois ".$date_fr.$export_pdf, "", "", "", "");?>
			<table width="100%" border="0" cellspacing="01" cellpadding="01" id="detail_mois">
				<tr class="TDDataListTitre">
					<td>N°</td>
					<td>Date</td>
					<td>Demande</td>
					<td>Lieu</td>
					<td>Durée</td>
				</tr>
<?
$query = 	"SELECT num_tache_client, num_intervention_demande, id_demande_tache_fk, date_realisation, nom_site, temps_intervention, 
			".$TblDemandeInter.".id_client_fk ,
			id_demande_tache, id_intervention 
			FROM ".$TblIntervention."
			LEFT JOIN ".$TblDemandeInter."
			ON id_demande_tache_fk = id_demande_tache
			LEFT JOIN ".$TblSite."
			ON id_site_fk = id_site
			WHERE id_cm_fk = ".$id_cm."
			AND date_realisation >= '".$date_debut."'
			AND date_realisation < '".$date_fin."'
			ORDER BY date_realisation";
			
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{	
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	$temps_intervention = strtok($data["temps_intervention"],":").":".strtok(":");
	
	if ($LogProfil == "ADM") {
		$chemin = "index.php?connect_client=".$data["id_client_fk"]."&id_demande_tache=".$data["id_demande_tache"]."&id_intervention=".$data["id_intervention"];
	}else{
		$chemin = "clt_tache.php?id_demande_tache=".$data["id_demande_tache"]."&id_intervention=".$data["id_intervention"];
	}
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:hand;" onclick="self.location.href='<?php echo $chemin;?>'">
					<td nowrap><?= $data["num_tache_client"]." - ".$data["num_intervention_demande"]; ?></td>
					<td><?= dateustofr($data["date_realisation"]);?></td>
					<td><?= getunicdata($TblDemandeInter,'id_demande_tache='.$data["id_demande_tache_fk"],'titre'); ?></td>
					<td><?= $data["nom_site"];?></td>
					<td><?= $temps_intervention;?></td>
				</tr>
<?
}
?>
			</table>
<?			WriteBoxData2End(); ?>
		</td>
	</tr>
</table>
<br>
<?}?>
<table border="0" width="95%" cellspacing="0" cellpadding="0" align="center">
<form action="<?= $FileName ?>" method="post" name="frm">
	<tr>		
		<td>
<?			WriteBoxData2Begin("detail_cm", "&nbsp;Synthèse mensuelle", "", "", "", ""); ?>
			<table width="100%" border="0" cellspacing="01" cellpadding="01" id="detail_cm">
				<tr class="TDDataListTitre">
					<td align="right">Mois</td>
					<td align="center">Solde début<br>de mois</td>
					<td align="right">Conso</td>
					<td align="right">Solde Actuel</td>
					<td align="center">Excédent facturé</td>
					<td align="center">Solde fin<br>de mois</td>
<?
				if ($LogProfil == "ADM"){
?>
					<td align="center">Excéd.</td>
					<td align="center">Commentaire excédent</td>
<?
				}
?>
				</tr>
<?
$DateDebut = GetUnicData($TblCM, " id_cm = ".$id_cm ,"date_debut");

// Date de mise en place du module CM
$annee_gestion_cm = "2007";
$mois_gestion_cm = "08";

// Gestion des profils : seul AXN peut modifié, sinon lecture seule
$disabled = ($Log_id_client != "0" && $Log_id_client != 0 && $Log_id_client != "" && $LogProfil != "ADM") ? 'disabled' : '' ;

$AnneeDebut = substr($DateDebut, 0, 4);
$MoisDebut = substr($DateDebut, 5, 2) - 1 ;
$Duree = GetUnicData($TblCM, " id_cm = ".$id_cm ,"duree");
for ($num_mois = 0; $num_mois < $Duree; $num_mois++ ){
	$MoisDebut = $MoisDebut + 1 ;
	if ($MoisDebut == 13){
		$AnneeDebut = $AnneeDebut + 1;
		$MoisDebut = 1;
	}
	$mois_debut_formate = (strlen($MoisDebut) == 1) ? "0".$MoisDebut : $MoisDebut;
	if ($AnneeDebut.$mois_debut_formate >= $annee_gestion_cm.$mois_gestion_cm){
		if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
		
		//  Attribution des excedents, validation d'intervention et validation d'exécdent
		$heure			= 00;
		$minute			= 00;
		
		if (getrecordcount($TblHistoriqueSolde,"id_cm_fk =".$_GET["id_cm"]." AND annee_mois='".($AnneeDebut.$mois_debut_formate)."'") != 0){
			$temps_excedent	= GetUnicData($TblHistoriqueSolde,"id_cm_fk =".$_GET["id_cm"]." AND annee_mois='".($AnneeDebut.$mois_debut_formate)."'","excedent_facture");
			$valid_excedent = GetUnicData($TblHistoriqueSolde,"id_cm_fk =".$_GET["id_cm"]." AND annee_mois='".($AnneeDebut.$mois_debut_formate)."'","valide_excedent");
			$commentaire_excedent	= GetUnicData($TblHistoriqueSolde,"id_cm_fk =".$_GET["id_cm"]." AND annee_mois='".($AnneeDebut.$mois_debut_formate)."'","commentaire_excedent");
		}else{
			$temps_excedent = "00:00:00";
			$valid_excedent = 0;
			$commentaire_excedent = "";
		}
		
		$tab_temps 		= explode(":",$temps_excedent);
		$heure			= $tab_temps[0];
		$minute			= $tab_temps[1];
		
		$date_debut = $AnneeDebut."-".$MoisDebut."-01";
		// calcul de la date de fin
		$mois_fin_contrat 	= $MoisDebut + 1;
		$annee_fin_contrat 	= $AnneeDebut;
		if ($mois_fin_contrat == 13){
			$annee_fin_contrat	= $annee_fin_contrat + 1;
			$mois_fin_contrat 	= 1;
		}
		$date_fin =  $annee_fin_contrat."-".$mois_fin_contrat."-01";
		// calcul de la date de fin
		$query = 	"SELECT * FROM ".$TblIntervention."
					LEFT JOIN ".$TblDemandeInter."
					ON id_demande_tache_fk = id_demande_tache
					LEFT JOIN ".$TblCM."
					ON id_cm_fk = id_cm
					WHERE id_cm_fk = ".$id_cm."
					AND date_realisation >= '".$date_debut."'
					AND date_realisation < '".$date_fin."'
					ORDER BY date_realisation";
		$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$Temps_Consommes = 0;
		while ($data = mysql_fetch_array($result)){
			if (substr($data["temps_intervention"],0,1)=="-"){
				$Temps_Consommes = $Temps_Consommes - ((substr($data["temps_intervention"], 1, 2)*60) + substr($data["temps_intervention"], 4, 2));
			}else{
				$Temps_Consommes = $Temps_Consommes + (substr($data["temps_intervention"], 0, 2)*60) + substr($data["temps_intervention"], 3, 2);
			}
		}
		$i++;
		$date_fr = $mois_debut_formate."/".$AnneeDebut;
?>
					<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:hand;">
						<td align="right" bgcolor="#fdeabc" onclick="affiche_detail('<?php echo $date_debut;?>','<?php echo $date_fin;?>','<?php echo $date_fr;?>');">
							<?=$date_fr;?>
							<input type="hidden" name="consommes_ini_<?=$i;?>" size="4" value="<?=$Temps_Consommes;?>">
						</td>
						<td align="right" onclick="affiche_detail('<?php echo $date_debut;?>','<?php echo $date_fin;?>','<?php echo $date_fr;?>');" id=tps_solde_<?=$i;?>>solde</td>
						<td align="right" onclick="affiche_detail('<?php echo $date_debut;?>','<?php echo $date_fin;?>','<?php echo $date_fr;?>');" id=tps_consommes_<?=$i;?>></td>
						<td align="right" onclick="affiche_detail('<?php echo $date_debut;?>','<?php echo $date_fin;?>','<?php echo $date_fr;?>');" id=tps_restant_<?=$i;?>></td>
						<!-- <td align="right" onclick="affiche_detail('<?php echo $date_debut;?>','<?php echo $date_fin;?>','<?php echo $date_fr;?>');" id=tps_excedent_<?=$i;?>></td> -->
						<td align="center" <?if ($LogProfil != "ADM"){?>onclick="affiche_detail('<?php echo $date_debut;?>','<?php echo $date_fin;?>','<?php echo $date_fr;?>');"<?}?>>
						<input type="hidden" name="mois_<?=$i;?>" size="6" value="<?=$AnneeDebut.$mois_debut_formate;?>">
<?
						// pour le visuel du client, si excedent facturé et temps != 00 alors on affiche
						if ($LogProfil != "ADM" && ($heure != "00" || $minute != "00") && $valid_excedent == "1"){
							echo $heure." h ".$minute;
						}
?>
						<div <?if ($LogProfil != "ADM"){?>style="display:'none';"<?}?>>
							<input type="text"  <?php echo $disabled;?> name="excedent_h_<?=$i;?>" id="excedent_h_<?=$i;?>" <?=$ReadOnly;?> size="1" maxlength="3" style="text-align:center;" value="<?=$heure?>" onKeyUp="heure(this.value,<?=$i;?>);" <?if ($LogProfil == "ADM") {?>onFocus="sauvegarde_valeur(this.value,'excedent_h_<?=$i;?>');"<?}?> onBlur="load_valeur(this.value,'excedent_h_<?=$i;?>');calcule();">
							h
							<input type="text" <?php echo $disabled;?> name="excedent_m_<?=$i;?>" id="excedent_m_<?=$i;?>" <?=$ReadOnly;?> size="1" maxlength="2" style="text-align:center;" value="<?=$minute?>" onKeyUp="minute(this.value,<?=$i;?>);" <?if ($LogProfil == "ADM") {?>onFocus="sauvegarde_valeur(this.value,'excedent_m_<?=$i;?>');"<?}?> onBlur="load_valeur(this.value,'excedent_m_<?=$i;?>');calcule();">
						</div>
						</td>
						<td align="right" onclick="affiche_detail('<?php echo $date_debut;?>','<?php echo $date_fin;?>','<?php echo $date_fr;?>');" id=tps_areporter_<?=$i;?>></td>
						<td align="center" <?if ($LogProfil != "ADM"){?>style="display:'none';"<?}?>><input <?php echo $disabled;?> type="checkbox" onclick="calcule()" name="valid_excedent_<?=$i;?>" id="valid_excedent_<?=$i;?>" <?php if ($valid_excedent == "1" ) echo "checked"; ?> value="1"></td>
						<td align="center" <?if ($LogProfil != "ADM"){?>style="display:'none';"<?}?>><input <?php echo $disabled;?> type="text" name="commentaire_excedent_<?=$i;?>" value="<?=$commentaire_excedent?>"></td>
					</tr>
<?
	}
}
if ($LogProfil == "ADM") {
	echo "<tr><td colspan='9'>";
	WriteBTNForm(false, $ShortFileName);
	echo "</td></tr>";
}
?>
			</table>
<?
			WriteBoxData2End(); ?>
		</td>
	</tr>
	</form>
</table>
<br>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
var old_valeur = '';
function sauvegarde_valeur(valeur,element){
	old_valeur	= valeur;
	//document.getElementById(element).value='';
}

function load_valeur(valeur,element){
	if(document.getElementById(element).value==''){
		document.getElementById(element).value	=	old_valeur;
		add_time();
	}
	old_value = '';
}

function affiche_detail(date_debut,date_fin,date_fr,valid_inter){
	self.location.href='<?=$ShortFileName;?>?id_cm=<?= $id_cm;?>&date_debut='+date_debut+'&date_fin='+date_fin+'&date_fr='+date_fr+'&valid_inter='+valid_inter;
}

calcule();

function heure(h,num){// Vérifie le champ Heures
	if (isNaN(h)) {alert("Le champ \"Heures\" du temps passé n'est pas valide.\nFormat HH ou H (Numérique)");document.getElementById("excedent_h_"+num).value = ""} else {calcule();}
}

function minute(m,num){// Vérifie le champ Minutes
	if (isNaN(m) || m > 59) {alert("Le champ \"Minutes\" du temps passé n'est pas valide.\nFormat MM ou M (Numérique et <= 59)");document.getElementById("excedent_m_"+num).value = ""} else {calcule();}
}

function calcule(){
		areporter = 
<? 		// test si valeur negative
		$solde = GetUnicData($TblCM, " id_cm = ".$id_cm ,"solde_initial");
		if (substr($solde,0,1) == "-"){echo (strtok($solde,":")*60) - strtok(":");}
		else{echo (strtok($solde,":")*60) + strtok(":");}
?>
		;
		quantite = 
<?
		$quantite = GetUnicData($TblCM, " id_cm = ".$id_cm ,"quantite");
		echo (strtok($quantite,":")*60) + strtok(":");
?>
		;
<?	for($j=1; $j <= $i ; $j++){?>
		solde = quantite + areporter;
		consommes = parseFloat(frm.consommes_ini_<?=$j;?>.value);
		restant = solde - consommes;
		if(restant<0) {excedent = 0 - restant;} else {excedent = 0;}
		
		if (document.getElementById("valid_excedent_<?=$j;?>").checked == true){
			// si l'heure des excedent est vide, alors 0
			if (isNaN(parseFloat(frm.excedent_h_<?=$j;?>.value))){h_excedent = 0;}
			else{h_excedent = parseFloat(frm.excedent_h_<?=$j;?>.value);}
			// si les minutes des excedent sont vide, alors 0
			if (isNaN(parseFloat(frm.excedent_m_<?=$j;?>.value))){m_excedent = 0;}
			else{m_excedent = parseFloat(frm.excedent_m_<?=$j;?>.value);}
			
			// Calcul
			excedent_facture = m_excedent + (60 * h_excedent);
		}else{
			excedent_facture = 0;
		}
		
		//alert ('test:'+parseFloat(frm.excedent_h_1.value));
		areporter = restant + excedent_facture;
		document.getElementById("tps_solde_<?=$j;?>").innerHTML = tps(solde);
		document.getElementById("tps_consommes_<?=$j;?>").innerHTML = tps(consommes);
		document.getElementById("tps_restant_<?=$j;?>").innerHTML = tps(restant);
		//document.getElementById("tps_excedent_<?=$j;?>").innerHTML = tps(excedent);
		// met en rouge si l'exedent est supérieur à celui autorisé
		if (excedent > document.getElementById("excedent_autorise").value){
			document.getElementById("tps_restant_<?=$j;?>").bgColor = "#f79421";
		}else{
			document.getElementById("tps_restant_<?=$j;?>").bgColor = "#fdeabc";
		}
		document.getElementById("tps_areporter_<?=$j;?>").innerHTML = tps(areporter);
<?}?>
}


function tps(tps)
{
		if(tps<0) {tps = Math.abs(tps); signe = '- ';} else {tps = tps; signe = '';}
		m = tps % 60;
		h = (tps - m)/60;
		if (m<10) {m = '0' + m;}
		tps = signe + h + ' h ' + m;
		return tps;
}

//-->
</SCRIPT>
<?
include "inc/bas.php";
?>