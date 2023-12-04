<?php
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";
?>
<script language="JavaScript">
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
</script>
<?
$id_cm = $_GET["id_cm"];

if ($_POST["sub"] != ""){
	if ($_POST["date_debut"] 			== "") { $date_debut 			= "NULL"; } else { $date_debut 			= dateFRtoUS($_POST["date_debut"]);		}
	if ($_POST["date_fin"] 				== "") { $date_fin	 			= "NULL"; } else { $date_fin 			= dateFRtoUS($_POST["date_fin"]);		}
	$solde_H	= (empty($_POST["solde_initial_H"])) ? "00" : $_POST["solde_initial_H"];
	$solde_M	= (empty($_POST["solde_initial_M"])) ? "00" : $_POST["solde_initial_M"];
	$solde		= $solde_H.":".$solde_M;
	
	$quantite_H	= (empty($_POST["quantite_h"])) ? "00" : $_POST["quantite_h"];
	$quantite_M	= (empty($_POST["quantite_m"])) ? "00" : $_POST["quantite_m"];
	$quantite	= $quantite_H.":".$quantite_M;
	
	$excedent_autorise_h 	= (empty($_POST["excedent_autorise_h"])) ? "00" : $_POST["excedent_autorise_h"];
	$excedent_autorise_m	= (empty($_POST["excedent_autorise_m"])) ? "00" : $_POST["excedent_autorise_m"];
	$excedent_autorise		= $excedent_autorise_h.":".$excedent_autorise_m;
	
	($_POST["plafonner"] == 1) ? $plafonner = $_POST["plafonner"] : $plafonner = 0;
    ($_POST["excedent_facturable"] == 1) ? $excedentFacturable = $_POST["excedent_facturable"] : $plafonner = 0;

    $plafond_h 	= (empty($_POST["plafond_h"])) ? "00" : $_POST["plafond_h"];
    $plafond_m	= (empty($_POST["plafond_m"])) ? "00" : $_POST["plafond_m"];
    $plafond		= $plafond_h.":".$plafond_m;

	if ( $id_cm != "")
	// mise à jour
	{
        $query = 	"UPDATE ".$TblCM." SET
					id_client_fk		  = '".$_POST["id_client_fk"]."',
					num_cm				  = '".$_POST["num_cm"]."',
					intitule			  = '".$_POST["intitule"]."',
					date_debut			  = '".$date_debut."',
					duree				  = '".$_POST["duree"]."',
					date_fin			  = '".$date_fin."',
					id_type_fk			  = '".$_POST["id_type_fk"]."',
					id_etat_fk			  = '".$_POST["id_etat_fk"]."',
					commentaire_contrat	  = '".$_POST["commentaire_contrat"]."',
					commentaire_axn		  = '".$_POST["commentaire_axn"]."',
					mail				  = '".$_POST["mail"]."',
					quantite			  = '".$quantite."',
					prix				  = '".str_replace(",",".",$_POST["prix"])."',
					prix_hors_forfait     = '".str_replace(",",".",$_POST["prix_hors_forfait"])."',
					periodicite			  = '".$_POST["periodicite"]."',
					paiement			  = '".$_POST["paiement"]."',
					excedent_autorise	  = '".$excedent_autorise."',
					plafonner             = '".$plafonner."',
					excedent_facturable   = '".$excedentFacturable."',
					plafond               = '".$plafond."',
					id_site_cm_fk		  = '".$_POST["id_site_cm_fk"]."',
					solde_initial		  = '".$solde."',
					mode_envoi			  = '".$_POST["mode_envoi"]."',
					telemaintenance		  = '".$_POST["telemaintenance"]."'
					WHERE id_cm = ".$id_cm;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblCM." (
					id_client_fk,
					num_cm,
					intitule,
					date_debut,
					duree,
					date_fin,
					id_type_fk,
					id_etat_fk,
					commentaire_contrat,
					commentaire_axn,
					mail,
					quantite,
					prix,
					prix_hors_forfait,
					periodicite,
					paiement,
					excedent_autorise,
					plafonner,
					plafond,
					id_site_cm_fk,
					solde_initial,
					mode_envoi,
					telemaintenance,
					excedent_facturable
					)
					VALUES(
					'".$_POST["id_client_fk"]."',
					'".$_POST["num_cm"]."',
					'".$_POST["intitule"]."',
					'".$date_debut."',
					'".$_POST["duree"]."',
					'".$date_fin."',
					'".$_POST["id_type_fk"]."',
					'".$_POST["id_etat_fk"]."',
					'".$_POST["commentaire_contrat"]."',
					'".$_POST["commentaire_axn"]."',
					'".$_POST["mail"]."',
					'".$quantite."',
					'".str_replace(",",".",$_POST["prix"])."',
					'".str_replace(",",".",$_POST["prix_hors_forfait"])."',
					'".$_POST["periodicite"]."',
					'".$_POST["paiement"]."',
					'".$excedent_autorise."',
					'".$_POST["plafonner"]."',
					'".$plafond."',   
					'".$_POST["id_site_cm_fk"]."',
					'".$solde."',
					'".$_POST["mode_envoi"]."',
					'".$_POST["telemaintenance"]."',
					'".$_POST["excedent_facturable"]."'
					)";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_cm = mysql_insert_id();
		
		$RedirectFile = $FileName."id_cm=".$id_cm;
	}
	// /ajout
	
	// mise à jour des frais
	foreach($_POST as $champs => $value){
		if (ereg("frais_H",$champs)){
			$id_site = substr($champs,strrpos($champs,'_')+1);
			$frais_H	= (empty($_POST["frais_H_".$id_site])) ? "00" : $_POST["frais_H_".$id_site];
			$frais_M	= (empty($_POST["frais_M_".$id_site])) ? "00" : $_POST["frais_M_".$id_site];
			$frais		= $frais_H.":".$frais_M;
			
			if (getrecordcount($TblSiteCM,"id_cm_fk = ".$id_cm." AND id_site_fk = ".$id_site) > 0){
				$query = "UPDATE ".$TblSiteCM." SET `frais` = '".$frais."' WHERE id_cm_fk = ".$id_cm." AND id_site_fk = ".$id_site;
			}else{
				$query = "INSERT INTO ".$TblSiteCM." 
				 (
				 id_site_fk,
				 id_cm_fk, 
				 frais
				 )
				 VALUES
				 (
				 '".$data["id_site"]."',
				 '".$id_cm."',
				 '".$frais."'
				 )";
			}
			mysql_query ($query);
		}
	}
?>

<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "<?=$RedirectFile;?>";
//-->
</SCRIPT>
<?
}

if ( $id_cm != ""){
	$query = "SELECT * FROM ".$TblCM." WHERE id_cm = ".$id_cm;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0){
		$data = mysql_fetch_array($result);
		$id_client_fk			= $data["id_client_fk"];
		$num_cm					= $data["num_cm"];
		$intitule				= $data["intitule"];
		$date_debut				= dateUStoFR($data["date_debut"]);
		$duree					= $data["duree"];
		$date_fin				= dateUStoFR($data["date_fin"]);
		$id_type_fk				= $data["id_type_fk"];
		$id_etat_fk				= $data["id_etat_fk"];
		$commentaire_contrat	= $data["commentaire_contrat"];
		$commentaire_axn		= $data["commentaire_axn"];
		$mail					= $data["mail"];
		$quantite				= $data["quantite"];
		$prix					= str_replace(".",",",$data["prix"]);
		$prix_hors_forfait   	= str_replace(".",",",$data["prix_hors_forfait"]);
		$periodicite			= $data["periodicite"];
		$paiement				= $data["paiement"];
		$excedent_autorise		= $data["excedent_autorise"];
		$plafonner              = $data["plafonner"];
		$excedentFacturable     = $data["excedent_facturable"];
		$plafond                = $data["plafond"];
		$id_site_cm_fk			= $data["id_site_cm_fk"];
		$solde_initial			= $data["solde_initial"];
		$mode_envoi				= $data["mode_envoi"];
		$telemaintenance		= $data["telemaintenance"];
	}
	$title = "Modification du contrat de maintenance n°".$num_cm;
}else{
	$title = "Création d'un contrat de maintenance ";
}

WriteTitrePage("Contrats de maintenance", "");?>

<table border="0" width="95%" cellspacing="0" cellpadding="0" align="center">
	<tr>
		<td>

<?			WriteBoxDataBegin($title, "center");?>

			<table border="0" width="100%" cellspacing="0" cellpadding="2" align="center">
			<form action="<?= $FileName ?>" method="post" name="frm2">
			<input type="hidden" name="sub" value="1">
				<tr>
					<td rowspan="2" height="100%">
			
<?			WriteBoxData2Begin("", "&nbsp;Identification du contrat", "", "", "", "");?>
						<table width="100%" border="0" cellspacing="0" cellpadding="2">
							<tr>
								<td class="TDFormTitre" nowrap align="right">Client*</td>
								<td class="TDFormData">
								<select name="id_client_fk">
										<option value=""></option>
<?
$query = "SELECT * FROM ".$TblClient." ORDER BY raison_sociale";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result)){
	if ($data["id_client"] == $id_client_fk) {$selected = "selected";} else {$selected = "";}
?>
										<option value="<?= $data["id_client"]?>" <?= $selected?>><?= $data["raison_sociale"]?></option>
<?
}
?>
									</select>
								</td>
							</tr><tr>
								<td class="TDFormTitre" nowrap align="right">N° CM*</td>
								<td><input type="text" name="num_cm" size="20" value="<?=$num_cm?>"></td>
							</tr>
								<tr>
								<td class="TDFormTitre" nowrap align="right">Intitulé CM</td>
								<td><input type="text" name="intitule" size="20" value="<?=$intitule?>"></td>
							</tr><tr>
								<td class="TDFormTitre" nowrap align="right">Date début*</td>
								<td><input type="text" name="date_debut" size="8" value="<?=$date_debut?>" onblur="EndDate();"><?Descript("jj/mm/aaaa");?></td>
							</tr><tr>
								<td class="TDFormTitre" nowrap align="right">Durée*</td>
								<td class="TDFormData"><input type="text" name="duree" size="1" value="<?=$duree?>" onblur="EndDate();"> mois</td>
							</tr><tr>
								<td class="TDFormTitre" nowrap align="right">Date fin*</td>
								<td><input type="text" name="date_fin" size="8" value="<?=$date_fin?>"></td>
							</tr><tr>
								<td class="TDFormTitre" nowrap align="right">Type de CM*</td>
								<td><select name="id_type_fk">
										<option value=""></option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'type_contrat_maintenance' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_type_fk) {$selected = "selected";} else {$selected = "";}
?>
										<option value="<?= $data["id_liste"]?>" <?= $selected?>><?= $data["libelle"]?></option>
<?
}
?>
									</select>
								</td>
							</tr><tr>
								<td class="TDFormTitre" nowrap align="right">État*</td>
								<td><select name="id_etat_fk">
										<option value=""></option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'etat_contrat_maintenance' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_etat_fk) {$selected = "selected";} else {$selected = "";}
?>
										<option value="<?= $data["id_liste"]?>" <?= $selected?>><?= $data["libelle"]?></option>
<?
}
?>
									</select>
								</td>
							</tr><tr>
								<td class="TDFormTitre" align="right">Commentaire contrat</td>
								<td><input type="text" name="commentaire_contrat" size="20" value="<?=$commentaire_contrat?>"></td>
							</tr><tr>
								<td class="TDFormTitre" align="right">Commentaire AXN</td>
								<td><input type="text" name="commentaire_axn" size="20" value="<?=$commentaire_axn?>"></td>
							</tr><tr>
								<td class="TDFormTitre" align="right"><!-- Email envoi contrat --></td>
								<td><input type="hidden" name="mail" size="20" value="<?=$mail?>"></td>
							</tr>
						</table> 
			
<?			WriteBoxData2End();?>
			
					</td><td>
			
<?			WriteBoxData2Begin("", "&nbsp;Élements de facturation", "", "", "", "");?>
			
						<table width="100%" border="0" cellspacing="0" cellpadding="2">
							<tr>
								<td class="TDFormTitre" nowrap align="right">Quota mensuel</td>
								<td class="TDFormData">
<?
$quantite_H = strtok($quantite,":");
$quantite_M = strtok(":");
?>
									<input type="text" name="quantite_h" maxlength="3" style="text-align:center;"  id="quantite_vendue_h" size="1" onchange="calcul_excedent_autorise();" onblur="calcul_excedent_autorise();" value="<?=$quantite_H?>">
									h
									<input type="text" name="quantite_m" maxlength="2" style="text-align:center;"  id="quantite_vendue_m" size="1" onchange="calcul_excedent_autorise();" onblur="calcul_excedent_autorise();" value="<?=$quantite_M?>">
								</td>
							</tr>
							<tr>
								<td class="TDFormTitre" nowrap align="right">Prix unitaire</td>
								<td class="TDFormData" nowrap><input type="text" name="prix" size="10" value="<?=$prix?>"> € HT</td>
							</tr>
							<tr>
								<td class="TDFormTitre" nowrap align="right">Prix hors forfait</td>
								<td class="TDFormData" nowrap><input type="text" name="prix_hors_forfait" size="10" value="<?=$prix_hors_forfait?>"> € HT</td>
							</tr>
							<tr>
								<td class="TDFormTitre" nowrap align="right">Périodicité</td>
								<td><select name="periodicite">
										<option value=""></option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'periode_contrat_maintenance' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $periodicite) {$selected = "selected";} else {$selected = "";}
?>
										<option value="<?= $data["id_liste"]?>" <?= $selected?>><?= $data["libelle"]?></option>
<?
}
?>
									</select>
								</td>
							</tr><tr>
								<td class="TDFormTitre" align="right">Mode de paiement</td>
								<td><select name="paiement">
										<option value=""></option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'type_facturation' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $paiement) {$selected = "selected";} else {$selected = "";}
?>
										<option value="<?= $data["id_liste"]?>" <?= $selected?>><?= $data["libelle"]?></option>
<?
}
?>
									</select>
								</td>
							</tr>
                            <tr>
                                <td class="TDFormTitre" align="right">Excédent facturable</td>
                                <td class="TDFormData">
                                    <input type="checkbox" name="excedent_facturable" value="1" <? if ($excedentFacturable == 1 || !isset($excedentFacturable)) { ?>checked="checked"<? } ?>>
                                </td>
                            </tr>
							<tr>
								<td class="TDFormTitre" align="right">Excédent autorisé</td>
								<td class="TDFormData" nowrap>
<?
$excedent_autorise_h = strtok($excedent_autorise,":");
$excedent_autorise_m = strtok(":");
?>
									<input type="text" id="excedent_autorise_h" name="excedent_autorise_h" size="1" maxlength="2" style="text-align:center;" value="<?=$excedent_autorise_h?>">
									h
									<input type="text" id="excedent_autorise_m" name="excedent_autorise_m" size="1" maxlength="2" style="text-align:center;" value="<?=$excedent_autorise_m?>">
								</td>
							</tr>					
							<tr>
								<td class="TDFormTitre" align="right">Contrat plafonné</td>
								<td class="TDFormData">
								    <input type="checkbox" name="plafonner" value="1" <? if ($plafonner == 1 || !isset($plafonner)) { ?>checked="checked"<? } ?>>
								    <?php if ($id_cm != "") { ?><img src="img/ico_info.gif" alt="Information" title="Attention, si le suivi mensuel a été consulté une fois, les mois ne seront pas automatiquement plafonnés. Merci de les saisir manuellement si besoin" /><?php } ?>
								</td>
							<tr>
								<td class="TDFormTitre" align="right">Plafonné à</td>
								<td class="TDFormData" nowrap>
<?
$plafond_h = strtok($plafond,":");
$plafond_m = strtok(":");
?>
									<input type="text" id="plafond_h" name="plafond_h" size="1" maxlength="3" style="text-align:center;" value="<?php echo $plafond_h; ?>">
									h
									<input type="text" id="plafond_m" name="plafond_m" size="1" maxlength="2" style="text-align:center;" value="<?php echo $plafond_m; ?>">
								</td>
							</tr>
						</table>
			
<?			WriteBoxData2End();?>
			
					</td>
				</tr><tr>
					<td>
				
<?			WriteBoxData2Begin("", "&nbsp;Frais de déplacements ", "", "ico_plus_on.gif", "Ajouter un site", "popup('clt_site_pop.php?id_client=".$id_client_fk."', 'pop_AddTo_site', 'yes', 400, 300, 'yes', 1)");?>
						<div style="height: 140px; overflow: auto;">
						<table width="100%" border="0" cellspacing="2" cellpadding="2">
<?
if ($id_client_fk != ""){
	$query = "SELECT * FROM ".$TblSite." LEFT JOIN ".$TblSiteCM." ON id_site = id_site_fk WHERE id_client_fk = ".$id_client_fk." AND (id_cm_fk = ".$id_cm." OR id_cm_fk is null) AND site_actif = 1 ORDER BY nom_site";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result)){
		$frais_H				= substr($data["frais"], 0, 2);
		$frais_M				= substr($data["frais"], 3, 2);
?>
							<tr>
								<td class="TDFormTitre" align="right"><?= $data["nom_site"]?></td>
								<td class="TDFormData" nowrap>
								<input type="text" name="frais_H_<?= $data["id_site"]?>" <?=$ReadOnly;?> size="1" maxlength="2" style="text-align:center;" value="<?=$frais_H;?>" onKeyUp="heure(this.value);" <?if ($LogProfil == "ADM") {?>onFocus="this.value=''"<?}?> onBlur="if(this.value==''){this.value='<?=$frais_H;?>';}">
								h
								<input type="text" name="frais_M_<?= $data["id_site"]?>" <?=$ReadOnly;?> size="1" maxlength="2" style="text-align:center;" value="<?=$frais_M;?>" onKeyUp="minute(this.value);" <?if ($LogProfil == "ADM") {?>onFocus="this.value=''"<?}?> onBlur="if(this.value==''){this.value='<?=$frais_M;?>';}">
								</td>
							</tr>
<?
	}
}
?>
						</table>
						</div>
			
<?			WriteBoxData2End();?>
			
					</td>
				</tr><tr>
					<td colspan="2">
			
<?			WriteBoxData3Begin();?>
			
						<table width="100%" border="0" cellspacing="0" cellpadding="2">
							<tr>
								<td class="TDFormTitre" width="50%" nowrap align="right">Solde initial</td>
<?
$solde_H = strtok($solde_initial,":");
$solde_M = strtok(":");
?>
								<td class="TDFormData" width="50%" nowrap>
								<input type="text" name="solde_initial_H" id="solde_initial_H" <?=$ReadOnly;?> size="1" maxlength="3" style="text-align:center;" value="<?=$solde_H;?>" onKeyUp="heure(this.value);" <?if ($LogProfil == "ADM") {?>onFocus="sauvegarde_valeur(this.value,'solde_initial_H');"<?}?> onBlur="load_valeur(this.value,'solde_initial_H');">
								h
								<input type="text" name="solde_initial_M" id="solde_initial_M" <?=$ReadOnly;?> size="1" maxlength="2" style="text-align:center;" value="<?=$solde_M;?>" onKeyUp="minute(this.value);" <?if ($LogProfil == "ADM") {?>onFocus="sauvegarde_valeur(this.value,'solde_initial_M');"<?}?> onBlur="load_valeur(this.value,'solde_initial_M');">
								</td>
							</tr><tr>
								<td class="TDFormTitre" nowrap align="right">Télémaintenance</td>
								<td><input type="checkbox" name="telemaintenance" value="1" <? if ($telemaintenance == 1) { ?> checked<? } ?>></td>
							</tr><tr>
								<td class="TDFormTitre" align="right"><!-- Mode d'envoi du suivi --></td>
								<td>
									<!-- <select name="mode_envoi">
										<option value=""></option>
										<option value="1" <?if($mode_envoi == 1){?> selected <?}?>>Lien mail</option>
										<option value="2" <?if($mode_envoi == 2){?> selected <?}?>>Pièce jointe</option>
									</select> -->
								</td>
							</tr><tr>
								<td colspan="2">
									<div style="margin-top:5px; margin-bottom:2px" align="center">
										<input type="submit" name="Enregistrer" value="Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
										<input type="reset" name="Annuler" value="Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
										<input type="button" name="Nouveau" value="Nouveau" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='<?=$ShortFileName;?>'">
									<div>
								</td>
							</tr>
						</table>
			
<?					WriteBoxData3End();?>
			
					</td>
				</tr>
			</form>
			</table>
<?			WriteBoxDataEnd();?>
			<br>
<!-- 										Formulaire  de 																			
												Recherche											  							 -->
			<table border="0" width="100%" cellspacing="0" cellpadding="2" align="center">
				<tr>
					<td>
						<form name="frm_recherche" action="" method="post" id="frm_recherche">
<?						WriteBoxData2Begin("Recherche", "&nbsp;Recherche", "", "", "", ""); ?>
						<table width="100%" border="0" cellspacing="01" cellpadding="01" id="Recherche">
							<tr class="TDDataListTitre">
								<td>Client</td>
								<td><input name="recherche_client" value="<?php echo $_POST["recherche_client"];?>" size="50"></td>
								<td>Etat</td>
								<td>
									<select name="recherche_etat">
										<option value="">Tous</option>
<?
										$result = mysql_query("SELECT id_liste, libelle FROM `t00_liste` WHERE famille = 'etat_contrat_maintenance'");
										while ($data = mysql_fetch_array($result)){
											$selected = ($_POST["recherche_etat"] == $data["id_liste"]) ? " selected " : "" ;
											echo '<option value="'.$data["id_liste"].'" '.$selected.'>'.$data["libelle"].'</option>';
										}
?>
									</select>
								</td>
								<td><input type="Submit" value="Rechercher" class="BTNValidOff"></td>
							</tr>
						</table>
<?						WriteBoxData2End(); 												?>
						</form>
					</td>
				</tr>
			</table>
<!-- 										Formulaire  de 																			
												Recherche											  							 -->
			<table border="0" width="100%" cellspacing="0" cellpadding="2" align="center">
				<tr>
					<td>
						<form name="frm" action="" method="post" id="frm">
						<INPUT type="hidden" id="OrderBy" name="OrderBy" value="">
<?						WriteBoxData2Begin("Intervention", "&nbsp;Listes des contrats de maintenance", "", "", "", ""); ?>
			
						<table width="100%" border="0" cellspacing="01" cellpadding="01" id="Intervention">
							<tr class="TDDataListTitre">
								<td><? SetOrderBy($ShortFileName."?", "raison_sociale", "Client")?></td>
								<td><? SetOrderBy($ShortFileName."?", "num_cm", "N° CM")?></td>
								<td><? SetOrderBy($ShortFileName."?", "type", "Type")?></td>
								<td><? SetOrderBy($ShortFileName."?", "paiement", "Mode fact.")?></td>
								<td><? SetOrderBy($ShortFileName."?", "periodicite", "Périodicité")?></td>
								<td><? SetOrderBy($ShortFileName."?", "date_debut", "Début")?></td>
								<td><? SetOrderBy($ShortFileName."?", "date_fin", "Fin")?></td>
								<td><? SetOrderBy($ShortFileName."?", "quantite", "Qté mensuel")?></td>
								<td><? SetOrderBy($ShortFileName."?", "etat", "État")?></td>
								<!-- <td align="center">Modif.</td> -->
								<td align="center">Détail</td>
							</tr>
<?
$orderby = ($_POST["OrderBy"]) ? $_POST["OrderBy"] : "raison_sociale";
// Si l'utilisateur a cliqué sur "Rechercher"								
if ($_POST["recherche_client"] || $_POST["recherche_etat"]){
	$recherche = "WHERE";
	$recherche .= ($_POST["recherche_client"]) 	?	" raison_sociale like '%".$_POST["recherche_client"]."%'" 	: " 1=1" ;
	$recherche .= ($_POST["recherche_etat"]) 	? 	" AND TblEtat.id_liste = ".$_POST["recherche_etat"]		 			: "" ;
}
// Si l'utilisateur a cliqué sur "Rechercher"								
$query =   "SELECT id_cm, num_cm, TblType.libelle AS type, TblPaiement.libelle AS paiement, TblPeriode.libelle AS periodicite, TblEtat.libelle AS etat, date_debut, date_fin, quantite, id_client, id_client_fk, raison_sociale
			FROM ".$TblCM."
			LEFT JOIN ".$TblListe." TblType
			ON TblType.id_liste = id_type_fk
			LEFT JOIN ".$TblListe." TblPaiement
			ON TblPaiement.id_liste = paiement
			LEFT JOIN ".$TblListe." TblPeriode
			ON TblPeriode.id_liste = periodicite
			LEFT JOIN ".$TblListe." TblEtat
			ON TblEtat.id_liste = id_etat_fk
			LEFT jOIN ".$TblClient."
			ON id_client_fk = id_client
			".$recherche."
			ORDER BY ".$orderby;
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_cm'] == $data["id_cm"]){$Class = "TDDataListOver";}
	
	$quantite_H = strtok($data["quantite"],":");
	$quantite_M = strtok(":");
?>
							<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;">
								<td onclick="self.location.href='<?=$ShortFileName;?>?id_cm=<?= $data["id_cm"]; ?>'"><?= $data["raison_sociale"] ?></td>
								<td onclick="self.location.href='<?=$ShortFileName;?>?id_cm=<?= $data["id_cm"]; ?>'" nowrap><?= $data["num_cm"] ?></td>
								<td onclick="self.location.href='<?=$ShortFileName;?>?id_cm=<?= $data["id_cm"]; ?>'" nowrap><?= $data["type"] ?></td>
								<td onclick="self.location.href='<?=$ShortFileName;?>?id_cm=<?= $data["id_cm"]; ?>'" nowrap><?= $data["paiement"] ?></td>
								<td onclick="self.location.href='<?=$ShortFileName;?>?id_cm=<?= $data["id_cm"]; ?>'" nowrap><?= $data["periodicite"] ?></td>
								<td onclick="self.location.href='<?=$ShortFileName;?>?id_cm=<?= $data["id_cm"]; ?>'" nowrap><?= dateUStoFR($data["date_debut"]) ?></td>
								<td onclick="self.location.href='<?=$ShortFileName;?>?id_cm=<?= $data["id_cm"]; ?>'" nowrap><?= dateUStoFR($data["date_fin"]) ?></td>
								<td onclick="self.location.href='<?=$ShortFileName;?>?id_cm=<?= $data["id_cm"]; ?>'" nowrap align="center"><?= $quantite_H ?>h<?= $quantite_M ?></td>
								<td onclick="self.location.href='<?=$ShortFileName;?>?id_cm=<?= $data["id_cm"]; ?>'" nowrap><?= $data["etat"] ?></td>
								<!-- <td align="center"><img src="img/ico_modif.gif" align="absmiddle" class="imgClick" alt="Modification" onclick="self.location.href='<?=$ShortFileName;?>?id_cm=<?= $data["id_cm"]; ?>'"></td> -->
								<td align="center"><img src="img/ico_fleche.gif" align="absmiddle" class="imgClick" alt="Détail" onclick="self.location.href='tache_lst.php?id_cm=<?= $data["id_cm"]; ?>'"></td>
							</tr>
<?
}
?>
						</table>

<?					WriteBoxData2End(); ?>
					</form>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>
<br>

<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--

function heure(h){		// Vérifie le champ Heures
	if (isNaN(h) && h!= "-") {alert("Le champ \"Heures\" du temps passé n'est pas valide.\nFormat HH ou H (Numérique)");}
}

function minute(m){		// Vérifie le champ Minutes
	if ((isNaN(m) && m!= "-") || m > 59) {alert("Le champ \"Minutes\" du temps passé n'est pas valide.\nFormat MM ou M (Numérique et <= 59)");}
}

function EndDate(){
	annee = parseInt(document.frm2.date_debut.value.substring(6,10));
	mois  = (document.frm2.date_debut.value.substring(3,5));
	jour  = parseInt(document.frm2.date_debut.value.substring(0,2));
	duree = parseInt(document.frm2.duree.value);
	
	mois = mois - 2;
	duree = mois + duree;
	mois = duree % 12;
	annee = annee + ((duree - mois)/12);
	mois = mois + 1;
	
 	myDate = new Date (annee,mois, 0 );		//Ici On récupère le nombre de jour du mois
 	jour = myDate.getDate ();				
	
	document.frm2.date_fin.value = (jour + "/" + mois + "/" + annee);
}

function calcul_excedent_autorise(){
	var heure	= parseInt(document.getElementById('quantite_vendue_h').value);
	var minute 	= parseInt(document.getElementById('quantite_vendue_m').value);
	
	if (minute >= 60){
		minute = 0;
		document.getElementById('quantite_vendue_m').value = 0;
	}
	
	heure	= heure*2;
	minute 	= minute*2;
	
	if (minute >= 60){
		heure = heure + 1;
		minute = minute - 60;
	}
	document.getElementById('excedent_autorise_m').value = minute;
	document.getElementById('excedent_autorise_h').value = heure;
}
//-->
</SCRIPT>

<?
include "inc/bas.php";
?>