<?
/**
 * PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
 *
 * Lorsque le profil connecté est "administrateur client", il a la possibilité de saisir certaines informations
 * Jusqu'alors, la gestion de ces droits concernant les listes déroulante se basait sur l'attribut "disabled"
 * Cet attribut ne retourne pas de valeur dans les $_POST
 * Cela vidait donc les données inscrites dans les listes de choix
 * Solution :
 * Lorsque $Disabled = "disabled" (cf. config.php), on écrit la requéte différenmment
 *  => on ne récupére QUE l'enregistrement associé é la liste
 *  => on enléve l'attribut "disabled" des listes de choix de cet écran (pas de modif du config)
 *
 * Cas particulier pour la case é cocher "Poste actif" :
 *  => une fonction javascript non-intrusive coche systématiquement la case sur l'événement onclick()
 *  => on enléve l'attribut "disabled" pour ce champ
 *
 * @author PMN 2012-06-19
 */

$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Fiche Poste", "img_titre_poste.gif");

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
	if ( $id_poste != "")
	{
        $query = "SELECT * FROM type_poste_avec_ecran WHERE id_type_poste_fk = (SELECT id_type_poste_fk FROM ".$TblPosteModel . " WHERE id_poste_modele = " . $id_poste_modele_fk . ")";
        $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        $typePosteAvecEcran = mysql_fetch_array($result);

        $query = "SELECT * FROM ".$TblUser." INNER JOIN ".$TblPosteUser." ON id_utilisateur_fk = id_utilisateur AND id_poste_fk = ".$id_poste." ORDER BY nom";
        $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        $utilisateursDuPoste = mysql_fetch_array($result);

        $query = "SELECT * FROM ".$TblEcran." INNER JOIN ".$TblPosteEcran." ON id_ecran_fk = id_ecran AND id_poste_fk = ".$id_poste." LEFT JOIN ".$TblListe." ON id_liste = id_marque_ecran_fk ORDER BY libelle, modele_ecran";
        $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        $ecrans = mysql_fetch_array($result);

        $query = "SELECT libelle, nom_logiciel, id_type_licence_fk, nb_licence_poste, id_client_logiciel, date_achat, num_serie FROM ".$TblCLTLogiciel." RIGHT JOIN ".$TblPosteLogiciel." ON id_client_logiciel_fk = id_client_logiciel AND id_poste_fk = ".$id_poste." LEFT JOIN ".$TblLogiciel." ON id_logiciel = id_logiciel_fk LEFT JOIN ".$TblListe." ON id_liste = id_editeur_fk ".$SQL_WhereClient." ORDER BY libelle";
        $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        $logicielsInstalles = mysql_fetch_array($result);

        $query = "SELECT * FROM ".$TblPosteProto." WHERE id_poste_fk = ".$id_poste." ORDER BY nom_ordinateur";
        $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        $protocolesReseau = mysql_fetch_array($result);

        $ficheComplete = 1;

        if (!$_POST["nom_poste"] ||
            !$id_poste_modele_fk || $id_poste_modele_fk == "NULL" ||
            !$id_site_fk || $id_site_fk == "NULL" ||
            !$id_service_fk || $id_service_fk == "NULL" ||
            !$_POST["num_serie"] ||
            !$date_achat || $date_achat == "NULL" ||
            !$duree_garantie || $duree_garantie == "NULL" ||
            !$id_processeur_fk || $id_processeur_fk == "NULL" ||
            !$_POST["taille_disque_dur"] ||
            !$_POST["taille_memoire"] ||
            !$id_type_memoire_fk ||
            !$id_os_fk || $id_os_fk == "NULL" ||
            !$utilisateursDuPoste ||
            ($typePosteAvecEcran && !$ecrans) ||
            !$logicielsInstalles ||
            $protocolesReseau && (!$protocolesReseau['nom_ordinateur'] || !$protocolesReseau['domaine'] || ($protocolesReseau['dhcp'] == 0 && $protocolesReseau['adresse_ip'] == '...')) || !$protocolesReseau
        ) {
            $ficheComplete = 0;
        }

        $query = "SELECT * FROM ".$TblPoste." WHERE id_poste = ".$id_poste;
        $result = mysql_query($query);
        $poste = mysql_fetch_array($result);

        $details = $poste["details"];
        $passwordBios = $poste["password_bios"];

        if (isset($_POST["details"])) { $details = encrypt(stripslashes($_POST["details"])); }
        if (isset($_POST["password_bios"])) { $passwordBios = encrypt(stripslashes($_POST["password_bios"])); }

        $query = 	"UPDATE ".$TblPoste." SET 
					id_processeur_fk 		= ".$id_processeur_fk.", 
					id_site_fk				= ".$id_site_fk.",
					frequence_processeur 	= '".$_POST["frequence_processeur"]."', 
					nom_poste 				= '".$_POST["nom_poste"]."', 
					taille_disque_dur 		= '".$_POST["taille_disque_dur"]."', 
					taille_memoire  		= '".$_POST["taille_memoire"]."', 
					id_type_memoire_fk 		= ".$id_type_memoire_fk. ", 
					nb_slots  				= '".$_POST["nb_slots"]."', 
					nb_slots_libres 		= '".$_POST["nb_slots_libres"]."', 
					id_os_fk  				= ".$id_os_fk.", 
					id_service_fk 			= ".$id_service_fk. ", 
					id_poste_modele_fk  	= ".$id_poste_modele_fk.", 
					num_serie 				= '".$_POST["num_serie"]."', 
					num_serie_os            = '".$_POST["num_serie_os"]."',
					date_achat 				= ".$date_achat.", 
					duree_garantie 			= ".$duree_garantie.", 
					details 				= '".$details."',
					password_bios			= '".$passwordBios."', 
					poste_actif				= '".$_POST["poste_actif"]."',
					fiche_complete			= '".$ficheComplete."'
					WHERE id_poste = ".$id_poste;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

		$RedirectFile = $FileName;
	}
	// /mise à jour

	// ajout
	else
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
					 num_serie_os,
					 date_achat, 
					 duree_garantie, 
					 details,
					 password_bios,
					 poste_actif,
					 fiche_complete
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
					 '".$_POST["num_serie_os"]."',
					 ".$date_achat.", 
					 ".$duree_garantie.", 
					 '".encrypt($_POST["details"])."',
					 '".encrypt($_POST["password_bios"])."',
					 '".$_POST["poste_actif"]."',
					 '0'
					 )";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_poste = mysql_insert_id();

		$RedirectFile = $FileName."id_poste=".$id_poste;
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
		$num_serie_os           = $data["num_serie_os"];
		$date_achat 			= dateUStoFR($data["date_achat"]);
		$duree_garantie 		= $data["duree_garantie"];
		$details 				= $data["details"] ? decrypt($data["details"]) : '';
		$password_bios			= $data["password_bios"] ? decrypt($data["password_bios"]) : '';
		$poste_actif			= $data["poste_actif"];
		$immobilise				= $data["immobilise"];
		$libelle_comptable		= $data["libelle_comptable"];
		$num_immo_comptable    	= $data["num_immo_comptable"];
		$commentaires			= $data["commentaires"];
		$prix_achat				= $data["prix_achat"];
		$date_achat_immo		= dateUStoFR($data["date_achat_immo"]);
		$date_debut_immo		= dateUStoFR($data["date_debut_immo"]);
		$duree_immo				= $data["duree_immo"];
		$valeur_residuelle		= $data["valeur_residuelle"];
		$present				= $data["present"];
		$date_sortie			= dateUStoFR($data["date_sortie"]);
		$cause_absence			= $data["cause_absence"];
		$fiche_complete			= $data["fiche_complete"];

		$MsgErr = "";
	}
	else
	{
		$MsgErr = "<div align=\"center\" class=\"BOErr\">Erreur</div>";
	}

	$SousTitreRub = " Modification";
}
else
{
	$SousTitreRub = " Création";
}
?>

<table border="0" width="95%" cellspacing="02" cellpadding="02" align="center">
	<tr>
		<td>
			<table border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td align="center" class="TDTitreBoxData">
						&nbsp;<img src="img/ico_acces_rapide.gif" align="absmiddle">&nbsp;Accès rapide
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
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()" autocomplete="off">
		<td valign="top">
<?
			WriteBoxDataBegin("<img src=\"img/ico_tache_poste.gif\" align=\"absmiddle\">&nbsp;Identification du poste", "center");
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
								<td colspan="2"><input type="text" name="nom_poste" onchange="change_valeur(this.value,'libelle_comptable');" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="40" value="<?=$nom_poste;?>"></td>
							</tr><tr>
								<td class="TDFormTitre">Modèle <span style="color: red">&#42;</span></td>
								<td class="TDFormData">
									<select name="id_poste_modele_fk" class="<?=$ClassForm;?>" <?//=$Disabled;?>>
<?
// PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
if ($Disabled == "disabled") {
    $query_id = ($id_poste_modele_fk) ? $id_poste_modele_fk : 0;
    $query = "SELECT * FROM ".$TblPosteModel." WHERE id_poste_modele = ".$query_id;
} else {
    $query = "SELECT * FROM ".$TblPosteModel." ORDER BY id_type_poste_fk, id_marque_fk, modele_poste";
    echo '<option value="">____________</option>';
}
// /PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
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
								<td class="TDFormData"><input type="text" name="num_serie" autocomplete="new-num-serie" size="40" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$num_serie?>"></td>
							</tr><tr>
								<td class="TDFormTitre">Mot de passe bios <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
								<td class="TDFormData">
									<input type="password" name="password_bios" style="display:none" value="fake input" /> 
                                    <input type="password" id="password_bios" autocomplete="none" data-hide name="password_bios" size="40" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$password_bios?>">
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
                                    <textarea cols="40" rows="10" id="details" name="details" data-hide <?php if ($ReadOnly && $Log_ClientADM != "1"){ echo $ReadOnly.' class="'.$ClassForm.'"'; } ?>><?=$details;?></textarea>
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
// PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
if ($Disabled == "disabled") :
?>
if (document.getElementById('poste_actif')) {
    document.getElementById('poste_actif').onclick = function() {
    	document.getElementById('poste_actif').checked = true;
    }
}
<?php
endif;
// /PMN 2012-06-19 remplacement de l'attribut "disabled" au profit d'une liste é option unique car enregistrement utilisateur vide la donnée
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
        <? if ($id_poste) { include 'partials/forms/afficher_cacher_button.php'; } ?>
				<div align="center">
					<input type="submit" name="valider" value="Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
					<input type="reset" name="reset" value="Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
<?
					if ($ReadOnly == "") {
?>
						<input type="button" name="new" value="Nouveau" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='<?=$ShortFileName;?>'">
						<input type="button" name="copie" value="Copier" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='clt_copy_poste_frm.php?id_poste=<?= $id_poste;?>'">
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
<br>
<?
if ($id_poste != "")
{
?>
<table border="0" width="95%" cellspacing="1" cellpadding="2" align="center" _style="border:solid 1px #ECE9D8;">
	<tr>
		<td colspan="2">
<?
			if ($ReadOnly == "") { WriteBoxData2Begin("TR_users", "&nbsp;Utilisateurs du poste <span style='color: red'>&#42;</span>", "", "ico_modif.gif", "Modifier la liste des utilisateurs de ce poste", "popup('clt_poste_utilisateur_frm.php?id_poste=".$id_poste."', 'pop_AddTo_poste', 'yes', 800, 600, 'yes', 1)"); }
			else				 { WriteBoxData2Begin("TR_users", "&nbsp;Utilisateurs du poste <span style='color: red'>&#42;</span>", "", "", "", ""); }
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0" id="TR_users">
				<tr class="TDDataListTitre">
                    <td nowrap>Fiche</td>
					<td nowrap>Nom</td>
					<td nowrap>Prénom</td>
					<td nowrap>Login</td>
				</tr>
<?
	//$query = "SELECT * FROM ".$TblUser." RIGHT JOIN ".$TblPosteUser." ON id_utilisateur_fk = id_utilisateur AND id_poste_fk = ".$id_poste." ORDER BY nom";
	$query = "SELECT * FROM ".$TblUser." INNER JOIN ".$TblPosteUser." ON id_utilisateur_fk = id_utilisateur AND id_poste_fk = ".$id_poste." ORDER BY nom";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
?>
				<!-- <tr class="TDDataList1"> -->
				<tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
                    <td nowrap>
                        <a href="clt_utilisateur.php?id_utilisateur=<?= $data['id_utilisateur'] ?>">
                            <img src="img/ico_link.gif">
                        </a>
                    </td>
					<td nowrap><?= $data["nom"]; ?></td>
					<td nowrap><?= $data["prenom"]; ?></td>
					<td nowrap><? if ($ReadOnly == ""){echo $data["login_utilisateur"];}else{echo "****";} ?></td>
				</tr>
<?
	}
?>
			</table>
<?
			WriteBoxData2End();

            $id_poste_modele_fk = GetUnicData($TblPoste, "id_poste = ".$id_poste, "id_poste_modele_fk");

            if ($id_poste_modele_fk) {
                $query = "SELECT * FROM type_poste_avec_ecran WHERE id_type_poste_fk = (SELECT id_type_poste_fk FROM ".$TblPosteModel . " WHERE id_poste_modele = " . $id_poste_modele_fk . ")";
                $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
                $typePosteAvecEcran = mysql_fetch_array($result);

            } else {
                $typePosteAvecEcran = null;
            }


            if ($typePosteAvecEcran) {
                $libelle = "&nbsp;Écrans <span style='color: red'>&#42;</span>";
            } else {
                $libelle = "&nbsp;Écrans";
            }
?>

		</td>
	</tr><tr>
		<td colspan="2">
<?
			if ($ReadOnly == "") { WriteBoxData2Begin("TR_ecran", $libelle, "", "ico_modif.gif", "Modifier la liste des écrans installés sur ce poste", "popup('clt_poste_ecran_frm.php?id_poste=".$id_poste."', 'pop_AddTo_poste', 'yes', 400, 450, 'yes', 1)"); } //document.frm.submit()
			else				 { WriteBoxData2Begin("TR_ecran", $libelle, "", "", "", ""); }
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0" id="TR_ecran">
				<tr class="TDDataListTitre">
					<td nowrap>Marque</td>
					<td nowrap>Modèle</td>
					<td nowrap>Taille</td>
				</tr>
<?
	//$query = "SELECT * FROM ".$TblEcran." RIGHT JOIN ".$TblPosteEcran." ON id_ecran_fk = id_ecran AND id_poste_fk = ".$id_poste." LEFT JOIN ".$TblListe." ON id_liste = id_marque_ecran_fk ORDER BY libelle, modele_ecran";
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
			if ($ReadOnly == "") { WriteBoxData2Begin("TR_logiciel", "&nbsp;Logiciels installés <span style='color: red'>&#42;</span>", "", "ico_modif.gif", "Modifier la liste des logiciels installés sur ce poste", "popup('clt_poste_logiciel_frm.php?id_poste=".$id_poste."', 'pop_AddTo_poste', 'yes', 800, 600, 'yes', 1)"); }
			else				 { WriteBoxData2Begin("TR_logiciel", "&nbsp;Logiciels installés <span style='color: red'>&#42;</span>", "", "", "", ""); }
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0" id="TR_logiciel">
				<tr class="TDDataListTitre">
					<td nowrap>Éditeur</td>
					<td nowrap>Nom logiciel</td>
					<td nowrap>Licence</td>
					<td nowrap>Nb licences</td>
					<td nowrap>Nb postes</td>
					<td nowrap>N° de série</td>
				</tr>
<?
	$query = "SELECT libelle, nom_logiciel, id_type_licence_fk, nb_licence_poste, id_client_logiciel, date_achat, num_serie FROM ".$TblCLTLogiciel." RIGHT JOIN ".$TblPosteLogiciel." ON id_client_logiciel_fk = id_client_logiciel AND id_poste_fk = ".$id_poste." LEFT JOIN ".$TblLogiciel." ON id_logiciel = id_logiciel_fk LEFT JOIN ".$TblListe." ON id_liste = id_editeur_fk ".$SQL_WhereClient." ORDER BY libelle";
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
					<td nowrap align="center"><?= $data["num_serie"]; ?></td>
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
			if ($ReadOnly == "") { WriteBoxData2Begin("TR_reso", "&nbsp;Protocoles réseau <span style='color: red'>&#42;</span>", "", "ico_new.gif", "Ajouter un protocole", "popup('clt_poste_protocole_frm.php?id_poste=".$id_poste."', 'pop_AddTo_poste', 'yes', 400, 250, 'yes', 1)"); }
			else				 { WriteBoxData2Begin("TR_reso", "&nbsp;Protocoles réseau <span style='color: red'>&#42;</span>", "", "", "", ""); }
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0" id="TR_reso">
				<tr class="TDDataListTitre">
					<td nowrap>Protocole</td>
					<td nowrap>Adresse IP</td>
					<td nowrap>Nom ordinateur</td>
					<td nowrap>Domaine</td>
				</tr><tr class="TDDataList1">
<?
	$query = "SELECT * FROM ".$TblPosteProto." WHERE id_poste_fk = ".$id_poste." ORDER BY nom_ordinateur";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		$Protocole = GetUnicData($TblListe, "id_liste = ".$data["id_protocole_fk"], "libelle");
		if ($data["dhcp"] == 0) { $adresseip = $data["adresse_ip"]; } else { $adresseip = "DHCP"; }
?>
				<tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'" <?if ($LogProfil == "ADM"){?>style="cursor:pointer;" onclick="popup('clt_poste_protocole_frm.php?id_poste=<?=$id_poste;?>&id_protocole_fk=<?=$data["id_protocole_fk"];?>', 'pop_AddTo_poste', 'yes', 400, 250, 'yes', 1)"<?}?>>
					<td nowrap><?= $Protocole; ?></td>
					<td nowrap><?= $adresseip; ?></td>
					<td nowrap><?= $data["nom_ordinateur"]; ?></td>
					<td nowrap><?= $data["domaine"]; ?></td>
				</tr>
<?
	}
?>
				</tr>
			</table>
<?
			WriteBoxData2End();
?>

		</td>
	</tr><tr>
		<td colspan="2">
<?
			if ($ReadOnly == "") { WriteBoxData2Begin("TR_carte", "&nbsp;Cartes réseau", "", "ico_modif.gif", "Modifier la liste des cartes installés sur ce poste", "popup('clt_poste_carte_frm.php?id_poste=".$id_poste."', 'pop_AddTo_poste', 'yes', 800, 600, 'yes', 1)"); }
			else				 { WriteBoxData2Begin("TR_carte", "&nbsp;Cartes réseau", "", "", "", ""); }
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0" id="TR_carte">
				<tr class="TDDataListTitre">
					<td nowrap>Marque</td>
					<td nowrap>Modèle</td>
				</tr>
<?
	//$query = "SELECT * FROM ".$TblCarte." RIGHT JOIN ".$TblPosteCarte." ON id_carte_fk = id_carte AND id_poste_fk = ".$id_poste." ORDER BY nom_carte";
	$query = "SELECT * FROM ".$TblCarte." INNER JOIN ".$TblPosteCarte." ON id_carte_fk = id_carte AND id_poste_fk = ".$id_poste." ORDER BY nom_carte";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
?>
				<!-- <tr class="TDDataList1"> -->
				<tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td nowrap><?= $data["nom_carte"]; ?></td>
					<td nowrap><?= $data["debit_carte"]; ?></td>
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
			if ($ReadOnly == "") { WriteBoxData2Begin("TR_imprimante", "&nbsp;Imprimantes installées", "", "ico_modif.gif", "Modifier la liste des imprimantes installés sur ce poste", "popup('clt_poste_imprimante_frm.php?id_poste=".$id_poste."', 'pop_AddTo_poste', 'yes', 600, 500, 'yes', 1)"); }
			else				 { WriteBoxData2Begin("TR_imprimante", "&nbsp;Imprimantes installées", "", "", "", ""); }
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0" id="TR_imprimante">
				<tr class="TDDataListTitre">
					<td nowrap>Nom imprimante</td>
					<td nowrap>Marque</td>
					<td nowrap>Modèle</td>
					<td nowrap>Technologie</td>
					<td nowrap>Couleur</td>
					<td nowrap>Chemin réseau</td>
					<td nowrap>Locale</td>
				</tr>
<?
	$query = "SELECT * FROM ".$TblCLTImprim." RIGHT JOIN ".$TblPosteImprim." ON id_imprimante_fk = id_imprimante AND id_poste_fk = ".$id_poste." LEFT JOIN ".$TblImprimModel." ON id_imprimante_modele = id_imprimante_modele_fk LEFT JOIN ".$TblListe." ON id_liste = id_marque_imprimante_fk ".$SQL_WhereClient." ORDER BY nom_imprimante";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if (!is_null($data["id_technologie_imprimante_fk"])) { $Techno = GetUnicData($TblListe, "id_liste = ".$data["id_technologie_imprimante_fk"], "libelle");} else { $Techno = ""; }
		if (is_null($data["couleur"]) || $data["couleur"] == 0) { $ImgColor = "&nbsp;"; }
		else { $ImgColor = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Imprimante couleur\">"; }
		if (is_null($data["locale"]) || $data["locale"] == 0) { $ImgLocale = "&nbsp;"; }
		else { $ImgLocale = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Imprimante locale\">"; }
?>
				<!-- <tr class="TDDataList1"> -->
				<tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td nowrap><?= $data["nom_imprimante"]; ?></td>
					<td nowrap><?= $data["libelle"]; ?></td>
					<td nowrap><?= $data["modele_imprimante"]; ?></td>
					<td nowrap><?= $Techno; ?></td>
					<td nowrap align="center"><?= $ImgColor; ?></td>
					<td nowrap><?= $data["chemin_reseau"]; ?></td>
					<td nowrap align="center"><?= $ImgLocale; ?></td>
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
			if ($ReadOnly == "") { WriteBoxData2Begin("TR_peripherique", "&nbsp;Périphériques installés", "", "ico_modif.gif", "Modifier la liste des périphériques installés sur ce poste", "popup('clt_poste_peripherique_frm.php?id_poste=".$id_poste."', 'pop_AddTo_poste', 'yes', 550, 500, 'yes', 1)"); }
			else				 { WriteBoxData2Begin("TR_peripherique", "&nbsp;Périphériques installés", "", "", "", ""); }
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0" id="TR_peripherique">
				<tr class="TDDataListTitre">
					<td nowrap>Marque</td>
					<td nowrap>Type</td>
				</tr>
<?
	$query = "SELECT * FROM ".$TblPeripherique." INNER JOIN ".$TblPostePeriph." ON id_peripherique_fk = id_peripherique AND id_poste_fk = ".$id_poste." LEFT JOIN ".$TblListe." ON id_liste = id_type_peripherique_fk ORDER BY libelle";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if (!is_null($data["id_marque_peripherique_fk"])) { $Marque = GetUnicData($TblListe, "id_liste = ".$data["id_marque_peripherique_fk"], "libelle");} else { $Marque = ""; }
?>
				<!-- <tr class="TDDataList1"> -->
				<tr class="TDDataList1" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='TDDataList1'">
					<td nowrap><?= $Marque; ?> </td>
					<td nowrap><?= $data["libelle"]; ?></td>
				</tr>
<?
}
?>
			</table>
<?
			WriteBoxData2End();
?>
		</td>
	</tr>
</table>
<br>

<?
	// --------------------------------------------- LISTE DES TACHES --------------------------------------------- //
?>
<a name="a_taches" id="a_taches"></a>
<table border="0" width="95%" cellspacing="02" cellpadding="02" align="center">
	<tr>
		<form action="<?= $FileName ?>" method="post" name="frmTaches" _onsubmit="return CheckFormTaches()" autocomplete="off">
		<td valign="top">
<?
			WriteBoxDataBegin("<img src=\"img/ico_tache.gif\" align=\"absmiddle\">&nbsp;Demandes d'intervention", "center");
?>
			<div align="center"><br>
			<input type="button" name="newTache" style="width:260px;" value="Nouvelle demande d'intervention" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='clt_tache.php?id_poste=<?=$id_poste;?>'">
			<br>&nbsp;</div>
<?
			WriteBoxData2Begin("TR_TachesNULL", "&nbsp;Liste des demandes d'intervention", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="01" id="TR_TachesNULL">
				<tr class="TDDataListTitre">
					<td nowrap>N°</td>
					<td nowrap>Demande</td>
					<td nowrap>Description</td>
<?
if ($Log_ClientComplexe == 1)	// on est en mode Admin/User chez le client
{
?>
					<td nowrap>Validée</td>
<?
}
?>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
	$query = "SELECT * FROM ".$TblDemandeInter.$SQL_WhereClient." AND id_poste_fk = ".$id_poste." AND (id_etat_fk NOT IN (".id_etat_termine.",".id_etat_abandon.",".id_annule_interne.") OR id_etat_fk Is NULL) ORDER BY id_demande_tache DESC";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if ($Log_ClientComplexe == 1)	// on est en mode Admin/User chez le client
		{
			if (is_null($data["validation_adm_client"]) || $data["validation_adm_client"] == 0) { $ImgColor = "&nbsp;"; }
			else { $ImgColor = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Demande validée\">"; }
		}

		if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer" onclick="self.location.href='clt_tache.php?id_demande_tache=<?= $data["id_demande_tache"]; ?>'">
					<td><?= $data["num_tache_client"]; ?></td>
					<td nowrap><?= dateUStoFR($data["date_demande"]); ?></td>
					<td><?= $data["description_tache"]; ?></td>
<?
	if ($Log_ClientComplexe == 1)	// on est en mode Admin/User chez le client
	{
?>
					<td nowrap align="center"><?= $ImgColor; ?></td>
<?
	}
?>
				</tr>
<?
	}
?>
			</table>
<?
			WriteBoxData2End();
			WriteBoxData2Begin("TR_TachesNOTNULL", "&nbsp;Liste des interventions réalisées", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="01" id="TR_TachesNOTNULL">
				<tr class="TDDataListTitre">
					<td nowrap>N°</td>
					<td nowrap>Demande</td>
					<td nowrap>Description</td>
					<td nowrap>Intervenant</td>
					<td nowrap>Dernière inter.</td>
					<td nowrap>Temps</td>
					<td nowrap>État</td>
					<td nowrap><acronym title="Dernière date d'envoi de la fiche d'intervention par e-mail">Date e-mail</acronym></td>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
	$query = "SELECT * FROM ".$TblDemandeInter.$SQL_WhereClient." AND id_poste_fk = ".$id_poste." AND (id_etat_fk IN (".id_etat_termine.",".id_etat_abandon.",".id_annule_interne.")) ORDER BY id_demande_tache DESC";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
	    $Intervenant = "";
	    $query_intervenants = "SELECT DISTINCT intervenant.nom, intervenant.prenom
                                    FROM ".$TblIntervenant." AS intervenant
                                    LEFT JOIN ".$TblInterTache." AS tache ON tache.id_intervenant_fk = intervenant.id_intervenant
                                    LEFT JOIN ".$TblIntervention." AS intervention ON tache.id_intervention_fk = intervention.id_intervention
                               WHERE intervention.id_demande_tache_fk = ".$data["id_demande_tache"]." ORDER BY intervenant.nom, intervenant.prenom";
        $result_intervenants = mysql_query($query_intervenants) or ERROR(mysql_error()."<br><br>".$query_intervenants);
        while ($data_intervenants = mysql_fetch_array($result_intervenants))
        {
            $Intervenant .= strtoupper($data_intervenants["nom"])." ".$data_intervenants["prenom"]."<br />";
        }
		if (!is_null($data["id_etat_fk"]))
		{
			$Etat  = GetUnicData($TblListe, "id_liste = ".$data["id_etat_fk"], "libelle");
		}

		$date_realisation = GetUnicData($TblIntervention, "id_demande_tache_fk =".$data["id_demande_tache"], "Max(date_realisation)");
		$date_mail = GetUnicData($TblIntervention, "id_demande_tache_fk =".$data["id_demande_tache"], "Max(date_mail)");

		$Class = "TDDataListTacheTerminee";
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer" onclick="self.location.href='clt_tache.php?id_demande_tache=<?= $data["id_demande_tache"]; ?>'">
					<td><?= $data["num_tache_client"]; ?></td>
					<td nowrap><?= dateUStoFR($data["date_demande"]); ?></td>
					<td><?= $data["description_tache"]; ?></td>
					<td nowrap style="text-align:center;"><?= $Intervenant; ?></td>
					<td nowrap style="text-align:center;"><?php echo dateUStoFR($date_realisation); ?></td>
					<td style="text-align:center;"><?php echo substr($data["temps_total"], 0, strlen($data["temps_total"])-3) ; ?></td>
					<td><?= $Etat; ?></td>
					<td nowrap style="text-align:center;"><?php if ($date_mail == '0000-00-00') { echo '-'; } else { echo dateUStoFR($date_mail); } ?></td>
				</tr>
<?
	}
?>
			</table>
<?
			WriteBoxData2End();
			WriteBoxDataEnd();
?>
		</td>
	</tr>
</table>
<br>
<?
// --------------------------------------------- /LISTE DES TACHES --------------------------------------------- //
}
?>

<?
if ($id_poste != "")
{
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
/*
DisplayIt('TR_users', 'updownTR_users')
DisplayIt('TR_reso', 'updownTR_reso')
DisplayIt('TR_logiciel', 'updownTR_logiciel')
DisplayIt('TR_imprimante', 'updownTR_imprimante')
DisplayIt('TR_peripherique', 'updownTR_peripherique')
DisplayIt('TR_ecran', 'updownTR_ecran')
DisplayIt('TR_carte', 'updownTR_carte')
*/
//-->
</SCRIPT>
<script src="js/toggleVisibility.js"></script>

    <?
}
?>

<? include "inc/bas.php"; ?>

