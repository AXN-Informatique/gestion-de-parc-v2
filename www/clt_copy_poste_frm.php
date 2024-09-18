<script language="JavaScript">
function change_valeur(nom_poste, elementid){
	if (document.getElementById(elementid).value == ""){
		document.getElementById(elementid).value = nom_poste;
	}
}
</script>
<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

$id_poste = $_GET["id_poste"];
// validation du formulaire
if ($_POST["nom_poste"] != "")
{
	if ($_POST["id_processeur_fk"] 		== "") { $id_processeur_fk 		= "NULL"; } else { $id_processeur_fk 	= $_POST["id_processeur_fk"]; 				}
	if ($_POST["id_type_memoire_fk"] 	== "") { $id_type_memoire_fk 	= "NULL"; } else { $id_type_memoire_fk 	= $_POST["id_type_memoire_fk"]; 			}
	if ($_POST["id_site_fk"] 			== "") { $id_site_fk		 	= "NULL"; } else { $id_site_fk		 	= $_POST["id_site_fk"];			 			}
	if ($_POST["id_os_fk"] 		 		== "") { $id_os_fk 				= "NULL"; } else { $id_os_fk 		 	= $_POST["id_os_fk"];						}
	if ($_POST["id_service_fk"] 		== "") { $id_service_fk 		= "NULL"; } else { $id_service_fk 		= $_POST["id_service_fk"];					}
	if ($_POST["id_poste_modele_fk"] 	== "") { $id_poste_modele_fk 	= "NULL"; } else { $id_poste_modele_fk 	= $_POST["id_poste_modele_fk"];				}
	if ($_POST["date_achat"] 		 	== "") { $date_achat 			= "NULL"; } else { $date_achat		 	= "'".dateFRtoUS($_POST["date_achat"])."'";	}
	if ($_POST["duree_garantie"] 		== "") { $duree_garantie 		= "NULL"; } else { $duree_garantie		= $_POST["duree_garantie"];					}
	
	// mise à jour
	if ( $_POST["submit"] != "")
	{
		$query = 	"INSERT INTO ".$TblPoste." 
					 (
					 id_client_fk, 
					 id_processeur_fk, 
					 id_site_fk,
					 frequence_processeur, 
					 nom_poste, 
					 taille_disque_dur, 
					 taille_memoire, 
					 id_type_memoire_fk, 
					 nb_slots, 
					 nb_slots_libres, 
					 id_os_fk, 
					 id_service_fk, 
					 id_poste_modele_fk, 
					 num_serie, 
					 date_achat, 
					 duree_garantie, 
					 details,
					 password_bios,
					 poste_actif,
					 num_serie_os
					 )
					 VALUES
					 (
					 ".$Log_id_client.", 
					 ".$id_processeur_fk.", 
					 ".$id_site_fk.",
					 '".$_POST["frequence_processeur"]."', 
					 '".$_POST["nom_poste"]."', 
					 '".$_POST["taille_disque_dur"]."', 
					 '".$_POST["taille_memoire"]."', 
					 ".$id_type_memoire_fk. ", 
					 '".$_POST["nb_slots"]."', 
					 '".$_POST["nb_slots_libres"]."', 
					 ".$id_os_fk.", 
					 ".$id_service_fk. ", 
					 ".$id_poste_modele_fk.", 
					 '".$_POST["num_serie"]."', 
					 ".$date_achat.", 
					 ".$duree_garantie.", 
					 '".encrypt($_POST["details"])."',
					 '".encrypt($_POST["password_bios"])."',
					 '".$_POST["poste_actif"]."',
					 '".$_POST["num_serie_os"]."'
					 )";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_poste_new = mysql_insert_id();
		
		$query = "SELECT * FROM ".$TblPosteEcran." WHERE id_poste_fk = ".$id_poste ;
		$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		while ($data = mysql_fetch_array($result))
		{
			$query = 	"INSERT INTO ".$TblPosteEcran."(id_poste_fk, id_ecran_fk)
						VALUES (".$id_poste_new.",".$data["id_ecran_fk"].")";
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
		
		$query = "SELECT * FROM ".$TblPosteLogiciel." WHERE id_poste_fk = ".$id_poste ;
		$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		while ($data = mysql_fetch_array($result))
		{
			$query = 	"INSERT INTO ".$TblPosteLogiciel."(id_poste_fk, id_client_logiciel_fk)
						VALUES (".$id_poste_new.",".$data["id_client_logiciel_fk"].")";
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
		
		$RedirectFile = "clt_poste_frm.php?id_poste=".$id_poste_new;
	}
	// /ajout
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "<?=$RedirectFile;?>";
//-->
</SCRIPT>
<?
// validation du formulaire
}
if ( $id_poste != "")
{
	$query = "SELECT * FROM ".$TblPoste." WHERE id_poste = ".$id_poste;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_poste 				= $data["id_poste"];
		$id_processeur_fk 		= $data["id_processeur_fk"];
		$id_site_fk				= $data["id_site_fk"];
		$frequence_processeur 	= $data["frequence_processeur"];
		$nom_poste 				= $data["nom_poste"];
		$taille_disque_dur 		= $data["taille_disque_dur"];
		$taille_memoire 		= $data["taille_memoire"];
		$id_type_memoire_fk 	= $data["id_type_memoire_fk"];
		$nb_slots 				= $data["nb_slots"];
		$nb_slots_libres 		= $data["nb_slots_libres"];
		$id_os_fk 				= $data["id_os_fk"];
		$id_service_fk 			= $data["id_service_fk"];
		$id_poste_modele_fk 	= $data["id_poste_modele_fk"];
		$num_serie 				= $data["num_serie"];
		$date_achat 			= dateUStoFR($data["date_achat"]);
		$duree_garantie 		= $data["duree_garantie"];
		$details 				= $data["details"];
		$password_bios			= $data["password_bios"];
		$poste_actif			= $data["poste_actif"]; 
		
		$MsgErr = "";
	}
	else
	{
		$MsgErr = "<div align=\"center\" class=\"BOErr\">Erreur</div>";
	}
	
}
WriteTitrePage("Copier un poste", "ico_tache_poste.gif");
?>
<table border="0" width="95%" cellspacing="02" cellpadding="02" align="center">
	<tr>
		<td>
			<table border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td align="center" class="TDTitreBoxData">&nbsp;Poste à copier
						<select name="quick_nom_poste" onchange="self.location.href='<?=$ShortFileName;?>?id_poste='+this.value">
							<option value="">Choisissez un poste</option>
<?
$query = "SELECT * FROM ".$TblPoste.$SQL_WhereClient." ORDER BY nom_poste";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_poste"] == $quick_nom_poste) { $Selected = " selected"; } else { $Selected = ""; }
?>
							<option value="<?= $data["id_poste"]; ?>"<?=$Selected;?>><?= $data["nom_poste"]; ?></option>
<?
}
?>
						</select>&nbsp;
					</td>
				</tr>
			</table>
		</td>
	</tr><tr>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<td valign="top">
<?
			WriteBoxDataBegin("<img src=\"img/ico_tache_poste.gif\" align=\"absmiddle\">&nbsp;Copie du poste ".$nom_poste, "center");
?>
			<table width="100%" border="0" cellspacing="02" cellpadding="0" bgcolor="#FFF6E4">
				<tr>
					<td _valign="top">
                        <style>
                            .div-color-success {
                                background-color: #36A828;
                                color: white;
                                border: 1px white solid;
                                border-radius: 5px;
                                padding: 5px;
                                margin: 5px;
                                width: 200px;
                                text-align: center;
                            }
                            .div-color-danger {
                                background-color: #d91644;
                                color: white;
                                border: 1px white solid;
                                border-radius: 5px;
                                padding: 5px;
                                margin: 5px;
                                width: 200px;
                                text-align: center;
                            }
                        </style>

						<table width="100%" border="0" cellspacing="02" cellpadding="0" bgcolor="#FFF6E4">
                            <?
                            if ($id_poste) {
                            ?>
                                <tr>
                                <td class="TDFormTitre" colspan="2">
                                    <?
                                    if ($fiche_complete == 1) {
                                        echo '<div class="div-color-success">Fiche complète</div>';
                                    } else {
                                        echo '<div class="div-color-danger">Fiche non complète</div>';
                                    }
                                    ?>
                                </td>
                            </tr>
                            <?
                            }
                            ?>
                            <tr>
								<td class="TDFormTitre">Nom poste <span style="color: red">&#42;</span></td>
								<td colspan="2"><input type="text" name="nom_poste" onchange="change_valeur(this.value,'libelle_comptable');" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="40" value=""></td>
							</tr><tr>
								<td class="TDFormTitre">Modèle <span style="color: red">&#42;</span></td>
								<td class="TDFormData">
									<select name="id_poste_modele_fk" class="<?=$ClassForm;?>" <?//=$Disabled;?>>
<?
// PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste à option unique car enregistrement utilisateur vide la donnée
if ($Disabled == "disabled") {
    $query_id = ($id_poste_modele_fk) ? $id_poste_modele_fk : 0;
    $query = "SELECT * FROM ".$TblPosteModel." WHERE id_poste_modele = ".$query_id;
} else {
    $query = "SELECT * FROM ".$TblPosteModel." ORDER BY id_type_poste_fk, id_marque_fk, modele_poste";
    echo '<option value="">____________</option>';
}
// /PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste à option unique car enregistrement utilisateur vide la donnée
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	$Marque = GetUnicData($TblListe, "id_liste = ".$data["id_marque_fk"], "libelle");
	$Type 	= GetUnicData($TblListe, "id_liste = ".$data["id_type_poste_fk"], "libelle");
	if ($data["t14_actif"] == 1  || ($data["t14_actif"] == '0' && $data["id_poste_modele"] == $id_poste_modele_fk)){
	if ($data["id_poste_modele"] == $id_poste_modele_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
										<option value="<?= $data["id_poste_modele"]; ?>"<?=$Selected;?>><?= $Type." - ".$Marque." ".$data["modele_poste"]; ?></option>
<?
	}
}
?>
									</select><?=WriteIcoPopAddToCommon("modele_poste_pop.php", 450, 200);?>
								</td>
							</tr><tr>
							<td class="TDFormTitre">Site <span style="color: red">&#42;</span></td>
								<td class="TDFormData">
									<select name="id_site_fk" class="<?=$ClassForm;?>" <?//=$Disabled;?>>
<?
// PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
if ($Disabled == "disabled") {
    $query_id = ($id_site_fk) ? $id_site_fk : 0;
    $query = "SELECT * FROM ".$TblSite." WHERE id_site = ".$query_id;
} else {
    $query = "SELECT * FROM ".$TblSite." WHERE id_client_fk = ".$Log_id_client." AND site_actif = '1' ORDER BY nom_site";
    echo '<option value="">____________</option>';
}
// /PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result)){
	if ($data["id_site"] == $id_site_fk) {$Selected = " selected";}else{$Selected = "";}
?>
										<option value="<?=$data["id_site"];?>"<?=$Selected;?>><?=$data["nom_site"];?></option>
<?
}
?>
									</select><?=WriteIcoPopAddToCommon("clt_site_pop.php?id_client=".$Log_id_client, 450, 200);?>
								</td>
							</tr><tr>
								<td class="TDFormTitre">Service <span style="color: red">&#42;</span></td>
								<td class="TDFormData">
									<select name="id_service_fk" class="<?=$ClassForm;?>" <?//=$Disabled;?>>
<?
// PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
if ($Disabled == "disabled") {
    $query_id = ($id_service_fk) ? $id_service_fk : 0;
    $query = "SELECT * FROM ".$TblService." WHERE id_service = ".$query_id;
} else {
    $query = "SELECT * FROM ".$TblService.$SQL_WhereClient." ORDER BY nom_service";
    echo '<option value="">Non attribué</option>';
    echo '<option value="">____________</option>';
}
// /PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["t12_actif"] == 1  || ($data["t12_actif"] == '0' && $data["id_service"] == $id_service_fk)){
	if ($data["id_service"] == $id_service_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
										<option value="<?= $data["id_service"]; ?>"<?=$Selected;?>><?= $data["nom_service"]; ?></option>
<?
	}
}
?>
									</select><?=WriteIcoPopAddToCommon("clt_service_pop.php", 450, 150);?>
								</td>
							</tr><tr>
								<td class="TDFormTitre">N° série <span style="color: red">&#42;</span></td>
								<td class="TDFormData"><input type="text" name="num_serie" autocomplete="new-num-serie" size="40" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value=""></td>
							</tr><tr>
								<td class="TDFormTitre">Mot de passe bios <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
								<td class="TDFormData">
									<input type="password" name="password_bios" style="display:none" value="fake input" /> 
                                    <input type="password" id="password_bios" autocomplete="none" data-hide name="password_bios" size="40" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="">
                                </td>
							</tr><tr>
								<td class="TDFormTitre" valign="top">Poste actif</td>
								<td class="TDFormData"><input type="checkbox" name="poste_actif" id="poste_actif" value="1"<? if($poste_actif == "1" || !isset($_GET["id_poste"])) { ?> checked<? } ?> <?//=$Disabled;?>></td>
							</tr><tr>
			                    <td class="TDFormTitre" nowrap>Date d'achat <span style="color: red">&#42;</span></td>
			                    <td class="TDFormData" nowrap><input type="text" name="date_achat" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="10" style="text-align:right;" value="<?=$date_achat;?>"></td>
			                </tr><tr>
			                    <td class="TDFormTitre" nowrap>Durée garantie <span style="color: red">&#42;</span></td>
			                    <td class="TDFormData" nowrap><input type="text" name="duree_garantie" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="1" style="text-align:right;" value="<?=$duree_garantie;?>"> mois</td>
			                </tr><tr>
								<td class="TDFormTitre" colspan="2"><?= spacer(1, 40) ?></td>
							</tr>
						</table>
                        <small style="color: red">
                            Dans le cas d'une VM, reporter les informations de la machine physique <br>
                            (n° de série, date d'achat et durée de garantie)
                        </small>
					</td>
					<td>
						<table width="100%" border="0" cellspacing="02" cellpadding="0">
							<tr>
								<td class="TDFormTitre" align="right">
                                    Détails / Chronologie <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px">
                                    <textarea cols="40" rows="10" id="details" name="details" data-hide <?php if ($ReadOnly && $Log_ClientADM != "1"){ echo $ReadOnly.' class="'.$ClassForm.'"'; } ?>><?=decrypt($details);?></textarea>
								</td>
							</tr>
						</table>
					</td>
				</tr>
			</table>
            <?
			WriteBoxDataEnd();
?>
		</td>
	</tr>
</table>

<script type="text/javascript">
<!--
<?php
// PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste à option unique car enregistrement utilisateur vide la donnée
if ($Disabled == "disabled") :
?>
if (document.getElementById('poste_actif')) {
    document.getElementById('poste_actif').onclick = function() {
    	document.getElementById('poste_actif').checked = true;
    }
}
<?php
endif;
// /PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste à option unique car enregistrement utilisateur vide la donnée
?>
//-->
</script>

<table border="0" width="95%" cellspacing="1" cellpadding="2" align="center" _style="border:solid 1px #ECE9D8;">
	<tr>
		<td width="50%" valign="top">
<?
			WriteBoxData2Begin("", "&nbsp;Matériel", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="2" cellpadding="0">
				<tr>
					<td class="TDFormTitre" nowrap>Processeur <span style="color: red">&#42;</span></td>
					<td class="TDFormData" nowrap>
						<select name="id_processeur_fk" class="<?=$ClassForm;?>" <?//=$Disabled;?>>
<?
// PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
if ($Disabled == "disabled") {
    $query_id = ($id_processeur_fk) ? $id_processeur_fk : 0;
    $query = "SELECT * FROM ".$TblProcesseur." WHERE id_processeur = ".$query_id;
} else {
    $query = "SELECT * FROM ".$TblProcesseur." ORDER BY nom_processeur";
    echo '<option value="">____________</option>';
}
// /PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["t04_actif"] == 1  || ($data["t04_actif"] == '0' && $data["id_processeur"] == $id_processeur_fk)){
	if ($data["id_processeur"] == $id_processeur_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
							<option value="<?= $data["id_processeur"]; ?>"<?=$Selected;?>><?= $data["nom_processeur"]; ?></option>
<?
	}
}
?>
						</select><?=WriteIcoPopAddToCommon("processeur_pop.php", 450, 150);?>
						<input type="text" name="frequence_processeur" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="5" style="text-align:right;" title="Fréquence processeur" value="<?=$frequence_processeur;?>">Mhz
					</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap>Disque dur <span style="color: red">&#42;</span></td>
					<td class="TDFormData" nowrap><input type="text" name="taille_disque_dur" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="5" style="text-align:right;" value="<?=$taille_disque_dur;?>"> Go</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap>Mémoire <span style="color: red">&#42;</span></td>
					<td class="TDFormData" nowrap>
						<input type="text" name="taille_memoire" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="5" style="text-align:right;" value="<?=$taille_memoire;?>">
						<select name="id_type_memoire_fk" class="<?=$ClassForm;?>" <?//=$Disabled;?>>
<?
// PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
if ($Disabled == "disabled") {
    $query_id = ($id_type_memoire_fk) ? $id_type_memoire_fk : 0;
    $query = "SELECT * FROM ".$TblListe." WHERE id_liste = ".$query_id;
} else {
    $query = "SELECT * FROM ".$TblListe." WHERE famille = 'type_memoire' ORDER BY ordre, libelle";
    echo '<option value="">____________</option>';
}
// /PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["t00_actif"] == 1  || ($data["t00_actif"] == '0' && $data["id_liste"] == $id_type_memoire_fk)){
	if ($data["id_liste"] == $id_type_memoire_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
							<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
	}
}
?>
						</select><? WriteIcoPopAddToListe("type_memoire", "frm.id_type_memoire_fk"); ?>
					</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap>Nb slots présents</td>
					<td class="TDFormData" nowrap>
						<input type="text" name="nb_slots" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="1" style="text-align:right;" value="<?=$nb_slots;?>"> dont
						<input type="text" name="nb_slots_libres" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="1" style="text-align:right;" value="<?=$nb_slots_libres;?>"> libres
					</td>
				</tr>
			</table>
<?
			WriteBoxData2End();
?>
		</td>
		<td width="50%" valign="top" height="100%">
<?
			WriteBoxData2Begin("", "&nbsp;Système d'exploitation", "", "", "", "");

?>
			<table width="100%" border="0" cellspacing="02" cellpadding="0">
				<tr>
					<td class="TDFormTitre" nowrap>Système <span style="color: red">&#42;</span></td>
					<td class="TDFormData" nowrap>
					<select name="id_os_fk" class="<?=$ClassForm;?>" <?//=$Disabled;?>>
<?
// PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
if ($Disabled == "disabled") {
    $query_id = ($id_os_fk) ? $id_os_fk : 0;
    $query = "SELECT * FROM ".$TblListe." WHERE id_liste = ".$query_id;
} else {
    $query = "SELECT * FROM ".$TblListe." WHERE famille = 'os' ORDER BY ordre, libelle";
    echo '<option value="">____________</option>';
}
// /PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["t00_actif"] == 1  || ($data["t00_actif"] == '0' && $data["id_liste"] == $id_os_fk)){
	if ($data["id_liste"] == $id_os_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
							<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
	}
}
?>
						</select><? WriteIcoPopAddToListe("os", "frm.id_os_fk"); ?>
					</td>
				</tr><tr>
				    <td class="TDFormTitre" nowrap>N° de série OS</td>
                    <td class="TDFormData" nowrap><input type="text" name="num_serie_os" size="40" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$num_serie_os;?>"></td>
				</tr>
			</table>
<?
			WriteBoxData2End();
?>
		</td>
	</tr><tr>
<!-- 		<td width="100%">&nbsp;</td> -->
		<td colspan="2" align="right">
<?
if ($ReadOnly == "" || $Log_ClientADM == "1") {
    ?>
				<div align="center">
					<input type="submit" name="submit" value="Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
					<input type="reset" name="reset" value="Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
<?
					if ($ReadOnly == "") {
?>
						<input type="button" name="new" value="Nouveau" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='<?=$ShortFileName;?>'">
<?
					}
?>
				</div>
<?
}
?>
		</td>
		</form>
	</tr>
</table>


<table>
	<tr>
		<td colspan="2" width="50%" valign="top" height="100%">
		</td>
	</tr><tr>
		<td colspan="2">
<?
			WriteBoxData2Begin("TR_ecran", "&nbsp;Écrans", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0" id="TR_ecran">
				<tr class="TDDataListTitre">
					<td nowrap>Marque</td>
					<td nowrap>Modèle</td>
					<td nowrap>Taille</td>
				</tr>
<?
    if ($id_poste) {
	$query = "SELECT * FROM ".$TblEcran." INNER JOIN ".$TblPosteEcran." ON id_ecran_fk = id_ecran AND id_poste_fk = ".$id_poste." LEFT JOIN ".$TblListe." ON id_liste = id_marque_ecran_fk ORDER BY libelle, modele_ecran";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	
	while ($data = mysql_fetch_array($result))
	{
?>
				<!-- <tr class="TDDataList1"> -->
				<tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td nowrap><?= $data["libelle"]; ?></td>
					<td nowrap><?= $data["modele_ecran"]; ?></td>
					<td nowrap><?= $data["taille_ecran"]; ?></td>
				</tr>
<?
}
?>
			</table>
<?
			WriteBoxData2End();
?>
		</td>
	</tr><tr>
		<td colspan="2">
<?

			WriteBoxData2Begin("TR_logiciel", "&nbsp;Logiciels installés", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0" id="TR_logiciel">
				<tr class="TDDataListTitre">
					<td nowrap>Éditeur</td>
					<td nowrap>Nom logiciel</td>
					<td nowrap>Licence</td>
					<td nowrap>Nb licences</td>
					<td nowrap>Nb postes</td>
					<td nowrap>Date d'achat</td>
				</tr>
<?
}
	$query = "SELECT libelle, nom_logiciel, id_type_licence_fk, nb_licence_poste, id_client_logiciel, date_achat FROM ".$TblCLTLogiciel." RIGHT JOIN ".$TblPosteLogiciel." ON id_client_logiciel_fk = id_client_logiciel AND id_poste_fk = ".$id_poste." LEFT JOIN ".$TblLogiciel." ON id_logiciel = id_logiciel_fk LEFT JOIN ".$TblListe." ON id_liste = id_editeur_fk ".$SQL_WhereClient." ORDER BY libelle";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if (!is_null($data["id_type_licence_fk"])) { $Licence 	= GetUnicData($TblListe, "id_liste = ".$data["id_type_licence_fk"], "libelle"); } else { $Licence = ""; }
		//$NBPostes	= GetRecordCount($TblPosteLogiciel, "id_poste_fk = ".$id_poste." AND id_client_logiciel_fk = ".$data["id_client_logiciel"]);
			$NBPostes	= GetRecordCount($TblPosteLogiciel, " id_client_logiciel_fk = ".$data["id_client_logiciel"]);
		if ($NBPostes > 1) { $LibPoste = " postes"; } else { $LibPoste = " poste"; }
?>
				<!-- <tr class="TDDataList1"> -->
				<tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td nowrap><?= $data["libelle"]; ?></td>
					<td nowrap><?= $data["nom_logiciel"]; ?></td>
					<td nowrap><?= $Licence; ?></td>
					<td nowrap align="right"><?= $data["nb_licence_poste"]; ?></td>
					<td nowrap align="right"><?= $NBPostes.$LibPoste; ?></td>
					<td nowrap align="center"><?= dateUStoFR($data["date_achat"]); ?></td>
				</tr>
<?
}
?>
			</table>
<?
			WriteBoxData2End();
?>
		</td>
		</form>
	</tr>
</table>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
function CheckForm()
{
	
	if (frm.nom_poste.value == "")
	{
		alert("Merci de saisir le nom du poste");
		return false;
	}
	
}
//-->
</SCRIPT>
<? include "inc/bas.php"; ?>