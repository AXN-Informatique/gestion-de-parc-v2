<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";
include_once('inc/fonctions_calcul_synthese.php');


// Date de mise en place du module CM
$annee_gestion_cm = "2007";
$mois_gestion_cm = "08";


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

$query_cm = "SELECT * FROM ".$TblCM." WHERE id_cm = ".$_GET["id_cm"];
$result_cm = mysql_query($query_cm);
if (mysql_num_rows($result_cm) > 0){
    $data = mysql_fetch_array($result_cm);
    $id_client_fk_cm			= $data["id_client_fk"];
    $mode_facturation			= getunicdata($TblListe,"id_liste = ".$data["paiement"],"libelle");
    $periodicite				= getunicdata($TblListe,"id_liste = ".$data["periodicite"],"libelle");
    $num_cm_cm					= $data["num_cm"];
    $date_debut_cm				= dateUStoFR($data["date_debut"]);
    $DateDebut	       			= $data["date_debut"];
    $Duree    	       			= $data["duree"];
    $date_fin_cm				= dateUStoFR($data["date_fin"]);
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
    $netviewer					= ($data["telemaintenance"] == 1) ? "Oui" : "Non";
}

if ($_POST["submit"] != ""){
    $solde_init = array($solde_initial_H, $solde_initial_M);
    
    $annee_debut = substr($DateDebut, 0, 4);
    $mois_debut = substr($DateDebut, 5, 2) - 1 ;
    for ($num_mois = 0; $num_mois < $Duree; $num_mois++){
        $mois_debut++;
        if ($mois_debut == 13)
        {
            $annee_debut = $annee_debut + 1;
            $mois_debut = 1;
        }
        if ($mois_debut < 10) // Rajouter le 0 initial
        {
            $mois_debut = '0'.$mois_debut;
        }
        $i = $annee_debut.$mois_debut;
    
        if ($annee_debut.$mois_debut >= $annee_gestion_cm.$mois_gestion_cm)
        {
			$options = array('excedent_facture'     => array('excedent_facture_h' => empty($_POST["excedent_facture_h_".$i]) ? '00' : $_POST["excedent_facture_h_".$i],
			                                                 'excedent_facture_m' => empty($_POST["excedent_facture_m_".$i]) ? '00' : $_POST["excedent_facture_m_".$i]),
			                 'valide_excedent'      => empty($_POST["valide_excedent_".$i]) ? 0 : $_POST["valide_excedent_".$i],
			                 'commentaire_excedent' => empty($_POST["commentaire_excedent_".$i]) ? '' : $_POST["commentaire_excedent_".$i],
			                 'plafonnement'         => empty($_POST["plafonnement_".$i]) ? 0 : $_POST["plafonnement_".$i]);
			$result = calcul_synthese_intermediaire_mois($id_cm, $solde_init, array($quantite_H, $quantite_M), $plafonner, array($plafond_H, $plafond_M), $i, $options);
			$solde_init = array($result['a_reporter']['a_reporter_h'], $result['a_reporter']['a_reporter_m']);
        }
	}
}
WriteTitrePage("Détail du contrat de maintenance", "");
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
						<?php if ($LogProfil == "ADM") { ?>
						    <td>Plafonné à</td>
						<?php } ?>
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
						<?php if ($LogProfil == "ADM") { ?>
						    <td align="center"><input type="hidden" id="plafond" value="<?php echo (($plafond_H*60)+$plafond_M); ?>"><?php if ($plafonner == 0) { echo "Illimité"; } else { echo $plafond_H.":".$plafond_M; } ?></td>
						<?php } ?>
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
			ORDER BY date_realisation, id_demande_tache, id_intervention";
			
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
					<?php if ($LogProfil == "ADM"){ ?>					
						<td align="right">Solde Actuel</td>
					<?php } ?>
					<td align="center">Excédent facturé</td>
                	<td align="center"><acronym title="Excédent a été facturé">Excéd.</acronym></td>
					<td align="center">Commentaire excédent</td>
					<?php if ($LogProfil == "ADM"){ ?>
						<td align="center"><acronym title="Plafonnement en fin de mois">Plaf.</acronym></td>
					<?php } ?>
					<td align="center">A reporter</td>
				</tr>
<?


// Gestion des profils : seul AXN peut modifié, sinon lecture seule
$disabled = ($Log_id_client != "0" && $Log_id_client != 0 && $Log_id_client != "" && $LogProfil != "ADM") ? 'disabled' : '' ;

$annee_debut = substr($DateDebut, 0, 4);
$mois_debut = substr($DateDebut, 5, 2) - 1 ;
for ($num_mois = 0; $num_mois < $Duree; $num_mois++){
	$mois_debut++;
	if ($mois_debut == 13)
    {
		$annee_debut = $annee_debut + 1;
		$mois_debut = 1;
	}
	if ($mois_debut < 10) // Rajouter le 0 initial
	{
	    $mois_debut = '0'.$mois_debut;
	}
	$i = $annee_debut.$mois_debut;
	
	$date_fr = $mois_debut."/".$annee_debut;
	
	$date_debut = $annee_debut."-".$mois_debut."-01";
	// calcul de la date de fin
	$mois_fin_contrat 	= $mois_debut + 1;
	$annee_fin_contrat 	= $annee_debut;
	if ($mois_fin_contrat == 13){
	    $annee_fin_contrat	= $annee_fin_contrat + 1;
	    $mois_fin_contrat 	= 1;
	}
	$date_fin =  $annee_fin_contrat."-".$mois_fin_contrat."-01";
	
	if ($annee_debut.$mois_debut >= $annee_gestion_cm.$mois_gestion_cm){
		if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
					<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:hand;">
						<td align="right" bgcolor="#fdeabc" onclick="affiche_detail('<?php echo $date_debut;?>','<?php echo $date_fin;?>','<?php echo $date_fr;?>');">
							<?=$date_fr;?>
						</td>
						<td align="right" onclick="affiche_detail('<?php echo $date_debut;?>','<?php echo $date_fin;?>','<?php echo $date_fr;?>');" id=tps_solde_<?=$i;?>>
						    <span id="solde_debut_<?php echo $i;?>"></span>
						    <input type="hidden" name="solde_debut_h_<?php echo $i;?>" id="solde_debut_h_<?php echo $i;?>" size="2">
						    <input type="hidden" name="solde_debut_m_<?php echo $i;?>" id="solde_debut_m_<?php echo $i;?>" size="2">
						</td>
						<td align="right" onclick="affiche_detail('<?php echo $date_debut;?>','<?php echo $date_fin;?>','<?php echo $date_fr;?>');" id=consommation_<?=$i;?>>
						</td>
						<?php if ($LogProfil == "ADM") { ?> <!-- solde actuel uniquement pour AXN -->
							<td align="right" onclick="affiche_detail('<?php echo $date_debut;?>','<?php echo $date_fin;?>','<?php echo $date_fr;?>');" id=solde_actuel_<?=$i;?>></td>
						<?php } ?>
						<td align="center" <?php if ($LogProfil != "ADM"){?>onclick="affiche_detail('<?php echo $date_debut;?>','<?php echo $date_fin;?>','<?php echo $date_fr;?>');"<?php }?>>
<?
						// pour le visuel du client, si excedent facturé et temps != 00 alors on affiche
						if ($LogProfil != "ADM" && ($heure != "00" || $minute != "00") && $valid_excedent == "1"){
							echo $heure." h ".$minute;
						}
?>
						<div <?if ($LogProfil != "ADM"){?>style="display:'none';"<?}?>>
							<input type="text"  <?php echo $disabled;?> name="excedent_facture_h_<?=$i;?>" id="excedent_facture_h_<?=$i;?>" <?=$ReadOnly;?> size="1" maxlength="3" style="text-align:center;" value="<?=$heure?>" onKeyUp="heure(this.value,<?=$i;?>);" <?if ($LogProfil == "ADM") {?>onFocus="sauvegarde_valeur(this.value,'excedent_facture_h_<?=$i;?>');"<?}?> onBlur="load_valeur(this.value,'excedent_facture_h_<?=$i;?>');">
							h
							<input type="text" <?php echo $disabled;?> name="excedent_facture_m_<?=$i;?>" id="excedent_facture_m_<?=$i;?>" <?=$ReadOnly;?> size="1" maxlength="2" style="text-align:center;" value="<?=$minute?>" onKeyUp="minute(this.value,<?=$i;?>);" <?if ($LogProfil == "ADM") {?>onFocus="sauvegarde_valeur(this.value,'excedent_facture_m_<?=$i;?>');"<?}?> onBlur="load_valeur(this.value,'excedent_facture_m_<?=$i;?>');">
						</div>
						</td>
						<td align="center"><input <?php echo $disabled;?> type="checkbox" name="valide_excedent_<?=$i;?>" id="valide_excedent_<?=$i;?>" value="1"></td>
						<td align="center"><input <?php echo $disabled;?> type="text" name="commentaire_excedent_<?=$i;?>" id="commentaire_excedent_<?=$i;?>"></td>
					    <?php if ($LogProfil == "ADM"){ ?>
					       <td align="center"><input type="checkbox" name="plafonnement_<?=$i;?>" id="plafonnement_<?=$i;?>" value="1"></td>
					    <?php } ?>
						<td align="right" onclick="affiche_detail('<?php echo $date_debut;?>','<?php echo $date_fin;?>','<?php echo $date_fr;?>');" id=tps_areporter_<?=$i;?>>
						    <span id="a_reporter_<?php echo $i;?>"></span>
						    <input type="hidden" name="a_reporter_h_<?php echo $i;?>" id="a_reporter_h_<?php echo $i;?>" size="2">
						    <input type="hidden" name="a_reporter_m_<?php echo $i;?>" id="a_reporter_m_<?php echo $i;?>" size="2">
						</td>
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

function heure(h,num){// Vérifie le champ Heures
	if (h != '-'){
		if (isNaN(h)) {alert("Le champ \"Heures\" du temps passé n'est pas valide.\nFormat HH ou H (Numérique)");document.getElementById("excedent_h_"+num).value = ""}
	}
}

function minute(m,num){// Vérifie le champ Minutes
	if (isNaN(m) || m > 59) {alert("Le champ \"Minutes\" du temps passé n'est pas valide.\nFormat MM ou M (Numérique et <= 59)");document.getElementById("excedent_m_"+num).value = ""}
}


//CALCUL A L'AFFICHAGE
calcul();

function calcul()
{
	var solde_initial_h = <?php echo $solde_initial_H; ?>;
	var solde_initial_m = <?php echo $solde_initial_M; ?>;
	var solde_initial = solde_initial_h + ":" + solde_initial_m;
	var quantite_h = <?php echo $quantite_H; ?>;
	var quantite_m = <?php echo $quantite_M; ?>;
	var quantite = quantite_h + ":" + quantite_m;
	var plafond_h = <?php echo $plafond_H; ?>;
	var plafond_m = <?php echo $plafond_M; ?>;
	var plafond = plafond_h + ":" + plafond_m;

	var resultat = httprequest('httprequest.php?action=calcul_donnees_synthese&id_cm=<?php echo $id_cm; ?>&date_debut=<?php echo $DateDebut; ?>&duree=<?php echo $Duree; ?>&date_fin=<?php echo $DateFin; ?>&solde_initial=' + escape(solde_initial) + '&quantite=' + escape(quantite) + '&plafonner=<?php echo $plafonner; ?>&plafond=' + escape(plafond));
    resultat = eval('(' + resultat + ')');
	
	// On replace toutes les informations dans le formulaire
	var annee_debut = <?php echo substr($DateDebut, 0, 4); ?>;
    var mois_debut = <?php echo substr($DateDebut, 5, 2) - 1; ?>;
	for (num_mois = 0; num_mois < <?php echo $Duree; ?>; num_mois++)
	{
		mois_debut++;
		if (mois_debut == 13)
		{
			annee_debut++;
			mois_debut = 1;
		}
		if (mois_debut < 10) // Rajouter le 0 initial
		{
		    mois_debut = "0" + mois_debut;
		}
		var i = String(annee_debut) + String(mois_debut);

		if (i >= <?php echo $annee_gestion_cm.$mois_gestion_cm; ?>)
		{
    		document.getElementById("solde_debut_h_" + i).value = resultat[i]["solde_debut"]["solde_debut_h"];
    		document.getElementById("solde_debut_m_" + i).value = resultat[i]["solde_debut"]["solde_debut_m"];
    		document.getElementById("solde_debut_" + i).innerHTML = affichage_temps(new Array(resultat[i]["solde_debut"]["solde_debut_h"], resultat[i]["solde_debut"]["solde_debut_m"]));
    		document.getElementById("consommation_" + i).innerHTML = affichage_temps(new Array(resultat[i]["consommation"]["consommation_h"], resultat[i]["consommation"]["consommation_m"]));
    		<?php if ($LogProfil == "ADM") { ?>
				document.getElementById("solde_actuel_" + i).innerHTML = affichage_temps(new Array(resultat[i]["solde_actuel"]["solde_actuel_h"], resultat[i]["solde_actuel"]["solde_actuel_m"]));
    		<?php } ?>
			document.getElementById("excedent_facture_h_" + i).value = resultat[i]["excedent_facture"]["excedent_facture_h"];
    		document.getElementById("excedent_facture_m_" + i).value = resultat[i]["excedent_facture"]["excedent_facture_m"];
    		document.getElementById("valide_excedent_" + i).checked = (resultat[i]["valide_excedent"] == 1) ? true : false;
    		document.getElementById("commentaire_excedent_" + i).value = resultat[i]["commentaire_excedent"];
    		<?php if ($LogProfil == "ADM") { ?>
    		   document.getElementById("plafonnement_" + i).checked = (resultat[i]["plafonnement"] == 1) ? true : false;
    		<?php } ?>
    		document.getElementById("a_reporter_h_" + i).value = resultat[i]["a_reporter"]["a_reporter_h"];
    		document.getElementById("a_reporter_m_" + i).value = resultat[i]["a_reporter"]["a_reporter_m"];
    		document.getElementById("a_reporter_" + i).innerHTML = affichage_temps(new Array(resultat[i]["a_reporter"]["a_reporter_h"], resultat[i]["a_reporter"]["a_reporter_m"]));
    
    		// On met en rouge si l'excedent est supérieur à celui autorisé
			<?php if ($LogProfil == "ADM") { ?>
				if (tempstosec(new Array(resultat[i]["solde_actuel"]["solde_actuel_h"], resultat[i]["solde_actuel"]["solde_actuel_m"])) < - document.getElementById("excedent_autorise").value)
				{
					document.getElementById("solde_actuel_" + i).bgColor = "#f79421";
				}
				else{
					document.getElementById("solde_actuel_" + i).bgColor = "#fdeabc";
				}
			<?php } ?>
		}
	}
}


function affichage_temps(temps)
{
    return temps[0] + ' h ' + temps[1];
}

function tempstosec(temps)
{
    if (temps[0].substr(0, 1) == '-')
    {
        return temps[0]*60 - temps[1];
    }
    else
    {
        return temps[0]*60 + temps[1];
    }
}


//-->
</SCRIPT>
<?
include "inc/bas.php";
?>