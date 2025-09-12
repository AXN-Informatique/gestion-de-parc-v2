<?php
// Obligatoire pour serveur sur nouvelle plateforme web
//session_start();
//error_reporting(null);
// Fin obligatoire

function getmicrotime(){
    $temps = microtime(true); // le paramètre true est optionnel, il indique que microtime retourne un nombre à virgule
    $temps = explode(' ', $temps);
    $temps = $temps['1'] + $temps['0'];
    return($temps);
}
$debut = getmicrotime();

include_once "config.php";
include_once "connexion.php";
include_once "restrictions.php";



/**
 * Routage : redirection vers index si les droits ne sont pas suffisants
 */
require_once "inc/permissions.php";

if (preg_match('/^\/(?<route>.*)\.php/', $_SERVER['REQUEST_URI'], $matches)) {
    if (isset($permissions[$matches['route']])) {
        if ($_SESSION['role'] > $permissions[$matches['route']]) {
            header('Location:/');
            return;
        }
    } else {
        if ($_SESSION['role'] > 1) {
            header('Location:/');
            return;
        }
    }
}

if ($LogProfil == "ADM") {
    $libelle_type_session = "Administrateur AXN";
} elseif (!empty($_SESSION["Log_login"])) {
	if ($Log_ClientADM == 0) $libelle_type_session = "Utilisateur client";
	else 					 $libelle_type_session = "Administrateur client";
}

header('Content-Type: text/html; charset=iso-8859-1');

?>
<html>
<head>
	<meta http-equiv="content-type" content="text/html; charset=iso-8859-1">
	<meta charset="iso-8859-1">
	<title><?=$CST_PageTitle;?></title>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script language="javascript" src="inc/script.js"></script>
	<link rel="stylesheet" href="css/main.css" type="text/css">
</head>

<body leftmargin="0" topmargin="0">

<div class="main_width">
	<table width="100%" _id="table_main" border="0" cellspacing="0" cellpadding="0">
		<tr>
			<td valign="bottom"><a href="index.php"><img src="img/logo_accueil.png" alt="Accueil" border="0"></a></td>
			<td id="bandeau_haut" align="right" valign="bottom" _style="background:url(img/extranet-gestion-parc.gif) no-repeat-y #36A828;width:100%;">
<?php
if (!empty($_SESSION["Log_login"])) {
?>
				<div align="right" style="margin-right:6px;margin-bottom:2px;">
				<table border="0" cellspacing="0" cellpadding="0" style="border:solid 1px #fff;background:#fdeabc;">
					<tr>
						<td colspan="2" style="background:#E0AD37;color:#fff;font-family:trebuchet ms;font-weight:bold;font-size:14px;letter-spacing:1px;padding:1px;border-bottom:solid 1px #fff;">
							<img src="img/ico_fiche_client_small.gif" align="absmiddle"> Connecté en tant que
						</td>
					</tr><tr>
						<td class="connected_box_titre">Client</td><td class="connected_box_data" nowrap>&raquo; <?php echo $Log_client; ?></td>
					</tr><tr>
						<td class="connected_box_titre">Profil</td><td class="connected_box_data" nowrap>&raquo; <?php echo ($Log_ClientADM == 0) ? "Utilisateur" : "Administrateur"; ?></td>
					</tr><tr>
						<td class="connected_box_titre">Session</td><td class="connected_box_data" nowrap>&raquo; <?php echo $libelle_type_session; ?></td>
					</tr>
				</table>
				</div>
<?php
} else echo '&nbsp;';
?>
<?php
// ---------------- Message pour les clients DEV qui n'ont plus de suivi dans la gestion de parc à partir du 01/09/2025 -------------------------------
$listeClientIdPoleDeveloppement = array(260, 208, 208, 318, 9, 359, 185, 200, 213, 165, 166, 54, 216, 192, 205, 124, 315, 139, 161, 160, 253, 253, 350, 173, 346, 352, 128, 223, 341, 310, 368, 335, 219, 125, 252, 326, 163, 327, 218, 222, 300);
if (!empty($_SESSION["Log_login"])) {
	if(in_array($_SESSION["Log_id_client"], $listeClientIdPoleDeveloppement)){
?>
<div style="text-align: left;font-family: Arial, sans-serif; background-color: #f5821f; padding: 5px; border: 1px solid #ddd;">
  <h2 style="color: #333;font-size: 16px;">&#128276; Information importante à nos clients</h2>
  <p style="font-size: 14px; margin: 5px 0px 0px 0px">
    Nous sommes actuellement en <strong>phase de refonte</strong> de notre système pour vous offrir un <strong>meilleur suivi</strong> et optimiser les <strong>délais </strong> concernant vos contrats du <em>pôle développement</em>.
  </p>
  <p style="font-size: 14px; margin: 5px 0px 0px 0px;">
    Vos accès restent ouverts en 2025 afin de vous permettre de consulter l'historique <strong>jusqu'au 31 août</strong> de vos contrats.
  </p>
  
  <p style="font-size: 12px; margin: 5px 0px 0px 0px">
    &#128233; Pendant cette période de transition, vous pouvez recevoir vos <strong>suivis mensuels sur simple demande par courriel</strong> adressé à votre interlocuteur habituel.
  </p>
  <p style="text-align:right; font-size: 11px; margin: 5px 0px 0px 0px">
    Merci de votre confiance et de votre compréhension.
  </p>
</div>
<?php
	}
}
?>


<?php
// ---------- menu du haut ----------
if (!empty($_SESSION["Log_login"])) {
?>
						<table width="100%" border="0" cellspacing="0" cellpadding="0" background="img/bg_MenuHaut.gif" style="border-style:solid;border-width: 1 0 0 0;border-color: #C6C4C4 #C6C4C4 #C6C4C4 #C6C4C4;">
							<tr>
								<td width="100%">&nbsp;</td>
								<td class="BoutonMenu3<?php echo get_menuh_current('index.php'); ?>" onMouseOver="this.className='BoutonMenu3On'" onMouseOut="this.className='BoutonMenu3<?php echo get_menuh_current('index.php'); ?>'" nowrap onclick="self.location.href='index.php'"><img src="img/ico_home.gif" align="absmiddle">&nbsp;Accueil</td>
								<td style="color:#C6C4C4;">|</td>
                                <?php
                                if ($_SESSION['role'] === $roles['Super-Administrateur']):
                                ?>
								<td class="BoutonMenu3<?php echo get_menuh_current('clt.php'); ?>"
                                    onMouseOver="this.className='BoutonMenu3On'"
                                    onMouseOut="this.className='BoutonMenu3<?php echo get_menuh_current('clt.php'); ?>'" nowrap onclick="self.location.href='clt.php?id_client=<?php echo $Log_id_client; ?>'">
                                    <img src="img/ico_btn_compte.gif" align="absmiddle">&nbsp;Mon compte
                                </td>
                                <?php
                                endif;
                                ?>
								<td style="color:#C6C4C4;">|</td>
								<td class="BoutonMenu3<?php echo get_menuh_current('procedure.php'); ?>" onMouseOver="this.className='BoutonMenu3On'" onMouseOut="this.className='BoutonMenu3<?php echo get_menuh_current('procedure.php'); ?>'" nowrap onclick="self.location.href='procedure.php'"><img src="img/ico_btn_contrat.gif" align="absmiddle">&nbsp;Mes procédures</td>
								<td style="color:#C6C4C4;">|</td>
								<td class="BoutonMenu3<?php echo get_menuh_current('contacts_axn.php'); ?>" onMouseOver="this.className='BoutonMenu3On'" onMouseOut="this.className='BoutonMenu3<?php echo get_menuh_current('contacts_axn.php'); ?>'" nowrap onclick="self.location.href='https://www.axn.fr/qui-sommes-nous/'"><img src="img/ico_btn_users_axn.gif" align="absmiddle">&nbsp;L'équipe AXN</td>
								<td style="color:#C6C4C4;">|</td>
								<td class="BoutonMenu3Off" onMouseOver="this.className='BoutonMenu3On'" onMouseOut="this.className='BoutonMenu3Off'" nowrap onclick="window.open('https://www.axn.fr')"><img src="img/ico_link.gif" align="absmiddle">&nbsp;www.axn.fr</td>
								<td style="color:#C6C4C4;">|</td>
								<td class="BoutonMenu3Off" onMouseOver="this.className='BoutonMenu3On'" onMouseOut="this.className='BoutonMenu3Off'" nowrap onclick="self.location.href='index.php?log=delog'"><img src="img/ico_deconnexion.gif" align="absmiddle">&nbsp;Déconnexion</td>
							</tr>
						</table>
<?
} else {
?>
						<table width="100%" border="0" cellspacing="0" cellpadding="0" background="img/bg_MenuHaut.gif" style="border-style:solid;border-width: 1 0 0 0;border-color: #C6C4C4 #C6C4C4 #C6C4C4 #C6C4C4;">
							<tr>
								<td width="100%">&nbsp;</td>
							</tr>
						</table>

<?
}
// ---------- /menu du haut ----------
?>

			</td>
		</tr>
	</table>
</div>


<table class="main_width" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td _colspan="2">
			<table border="0" width="100%" cellspacing="0" cellpadding="0" _height="100%">
				<tr>
					<td id="td_menu">
						<img src="img/parc.axn.fr.gif" alt="" border="0">
<?php
if (!empty($_SESSION["Log_login"])) {
	if ($LogProfil == "ADM") {
		//if ($Log_id_client != "0" && $Log_id_client != 0 && $Log_id_client != "") {

		get_menubox_titre("Outils");
		echo '<div><a href="index.php?deconnect_client=delog">Déconnexion client</a></div>';
		echo '<div><a href="index.php?liste=oui" class="'.get_menubox_current("index.php").'">Liste des clients</div></a>';
		//echo '<div style="margin-top:10px;"><a href="clt_tache_print.php" target="_blank">Fiche intervention vierge</div></a>';
		if ($Log_id_client == "0" && $Log_id_client == 0) {echo '<div><a href="img/principe.mht" target="_blank">Client complexe, kézako</div></a>';}
		get_menubox_end();

		get_menubox_titre("Gestion");
		//echo '<div><a href="clt_tache.php" class="'.get_menubox_current("clt_tache.php").'">Interventions</a></div>';
		echo '<div><a href="contrat_maintenance.php" class="'.get_menubox_current("contrat_maintenance.php").'">Fiches CM</a></div>';
		echo '<div><a href="suivi_cm.php" class="'.get_menubox_current("export").'">Export liste CM</a></div>';
		echo '<div><a href="export_temps_csv.php" target="_blank" class="'.get_menubox_current("export").'">Export des heures</a></div>';
		echo '<div><a href="export_heures_client.php" target="_blank" class="'.get_menubox_current("export").'">Export heures client</a></div>';

        if (!empty($_SESSION["Log_login"]) && $LogProfil == "ADM"){
            echo '<div><a href="export_postes_csv.php" target="_blank" class="'.get_menubox_current("export").'">Export des postes</a></div>';
            echo '<div><a href="suivi_clients_csv.php" target="_blank" class="'.get_menubox_current("export").'">Suivi clients</a></div>';
        }

		echo '<div><a href="http://manager.axn.fr" target="_blank">Manager Serveur web</a></div>';
		echo '<div><a href="parametres.php">Paramètres</a></div>';
		//echo '<div><a href="recherche.php" class="'.get_menubox_current("recherche.php").'">Recherches</a></div>';
		//echo '<div><a href="archi.php" class="'.get_menubox_current("archi.php").'">archi</a></div>';
		get_menubox_end();

		if ($Log_id_client == "0" && $Log_id_client == 0) {
			echo '
			<div style="background:#d8e4eb;margin-top:10px;margin-left:7px;border:dashed 1px #fff;width:165px;">
				<div style="padding:4px;border-bottom:dashed 1px #fff;font-weight:bold;color:#585858;t-ext-align:center;">
					&raquo; Fiche hors CM
				</div>
				<div style="font-size:10px;background:#adc1cd;padding:4px;color:#585858;">
					Pour une demande de fiche d\'intervention hors CM, connectez vous au client nommé <br>"<b> Client hors contrat de maintenance</b>"
				</div>
			</div>';
		}

		/*
		WriteBoxMenuGBegin("", "center");
		echo '<div class="titre_boite_menu"><span>&raquo;</span> Outils</div>';
		WriteItemMenuG("index.php?deconnect_client=delog", "Déconnexion client", "");
		WriteItemMenuG("index.php?liste=oui", "Liste des clients", "");
		echo "<br>";
		WriteItemMenuG("clt_tache_print.php", "Demande d'inter.", "");
		WriteItemMenuG("img/principe.mht", "Client complexe", "");
		WriteBoxMenuGEnd();
		*/
	//}
	}
	if ($Log_id_client != "0" && $Log_id_client != 0 && $Log_id_client != "") {
		// accès au suivi réservé à AXN, Client simple, Administrateur si client complexe
		if ($LogProfil == "ADM" || $Log_ClientComplexe == 0 || ($Log_ClientComplexe == 1 && $Log_ClientADM == 1)) {
			// 					CM
			//if (($Log_ClientADM != "0" && $Log_ClientADM != 0 && $Log_ClientADM != "") || $LogProfil == "ADM"){
				if (getrecordcount($TblCM,'id_client_fk ='.$Log_id_client) != 0){
					$libelle = (getrecordcount($TblCM,'id_client_fk ='.$Log_id_client) > 1) ? "Contrats" : "Contrat" ;
					get_menubox_titre($libelle);
					//$result = mysql_query("SELECT id_cm, num_cm FROM ".$TblCM." WHERE id_client_fk =".$Log_id_client." AND date_debut <= '".date("Y-m-d")."' AND date_fin >= '".date("Y-m-d")."'");
					$result = mysql_query("SELECT id_cm, num_cm FROM ".$TblCM." WHERE id_client_fk =".$Log_id_client." ORDER BY num_cm DESC");
					while ($data = mysql_fetch_array($result)){
						$classe = ($_SERVER["QUERY_STRING"] == 'id_cm='.$data["id_cm"]) ? 'current' : '' ;
						echo '<div><a href="tache_lst.php?id_cm='.$data["id_cm"].'" class="'.$classe.'">Suivi du contrat n°'.$data["num_cm"].'</a></div>';
					}
					get_menubox_end();
				}
			//}
			// 					CM
		}

		get_menubox_titre("Parc informatique");
        if ($LogProfil === "ADM" || (intval($Log_ClientComplexe) === $Log_ClientADM)) {
            echo '<div><a href="clt_poste_lst.php" class="' . get_menubox_current("clt_poste_lst.php") . '">Postes</a></div>';
        }
        if ($LogProfil == "ADM") {
            echo '<div><a href="clt_imprimante.php" class="' . get_menubox_current("clt_imprimante.php") . '">Imprimantes</a></div>';
            echo '<div><a href="clt_element_reseau.php" class="' . get_menubox_current("clt_element_reseau.php") . '">éléments réseau</a></div>';
            echo '<div><a href="clt_element_telecom.php" class="' . get_menubox_current("clt_element_telecom.php") . '">Éléments télécom</a></div>';
            echo '<div><a href="clt_logiciel.php" class="' . get_menubox_current("clt_logiciel.php") . '">Logiciels client</a></div>';
            echo '<div><a href="clt_utilisateur.php" class="' . get_menubox_current("clt_utilisateur.php") . '">Utilisateurs</a></div>';
            echo '<div><a href="clt_service.php" class="' . get_menubox_current("clt_service.php") . '">Services</a></div>';
            echo '<div><a href="clt_objets_compte_rendu.php" class="' . get_menubox_current("clt_objets_compte_rendu.php") . '">Objets de compte-rendu</a></div>';
        }
		echo '<div><a href="clt_tache.php" class="'.get_menubox_current("clt_tache.php").'">Interventions</a></div>';
		get_menubox_end();
		/*
		WriteBoxMenuGBegin("", "center");
		echo '<div class="titre_boite_menu"><span>&raquo;</span> Parc Informatique</div>';
		WriteItemMenuG("clt_poste_lst.php", "Postes", "clt_poste_lst.php, clt_poste_frm.php");
		WriteItemMenuG("clt_imprimante.php", "Imprimantes", "clt_imprimante.php");
		WriteItemMenuG("clt_element_reseau.php", "éléments réseau", "clt_element_reseau.php");
		WriteItemMenuG("clt_logiciel.php", "Logiciels client", "clt_logiciel.php");
		WriteItemMenuG("clt_utilisateur.php", "Utilisateurs", "clt_utilisateur.php");
		WriteItemMenuG("clt_service.php", "Services", "clt_service.php");
		WriteItemMenuG("clt_tache.php", "Interventions", "clt_tache.php");
		WriteBoxMenuGEnd();
		*/
	}

	if ($LogProfil == "ADM") {
		get_menubox_titre("Paramètres");
		echo '<div><a href="liste.php" class="'.get_menubox_current("liste.php").'">Listes</a></div>';
		echo '<div><a href="logiciel.php" class="'.get_menubox_current("logiciel.php").'">Logiciels</a></div>';
		echo '<div><a href="processeur.php" class="'.get_menubox_current("processeur.php").'">Processeurs</a></div>';
		echo '<div><a href="carte.php" class="'.get_menubox_current("carte.php").'">Cartes</a></div>';
		echo '<div><a href="ecran.php" class="'.get_menubox_current("ecran.php").'">Écrans</a></div>';
		echo '<div><a href="peripherique.php" class="'.get_menubox_current("peripherique.php").'">Périphériques</a></div>';
		echo '<div><a href="modele_poste.php" class="'.get_menubox_current("modele_poste.php").'">Modèles postes</a></div>';
		echo '<div><a href="modele_imprimante.php" class="'.get_menubox_current("modele_imprimante.php").'">Modèles imprimantes</a></div>';
		echo '<div><a href="intervenant.php" class="'.get_menubox_current("intervenant.php").'">Intervenants</a></div>';
		get_menubox_end();

		/*
		WriteBoxMenuGBegin("", "center");
		echo '<div class="titre_boite_menu"><span>&raquo;</span> Paramètres</div>';
		WriteItemMenuG("liste.php", "Listes", "liste.php");
		WriteItemMenuG("logiciel.php", "Logiciels", "logiciel.php");
		WriteItemMenuG("processeur.php", "Processeurs", "processeur.php");
		WriteItemMenuG("carte.php", "Cartes", "carte.php");
		WriteItemMenuG("ecran.php", "Écrans", "ecran.php");
		WriteItemMenuG("peripherique.php", "Périphériques", "peripherique.php");
		WriteItemMenuG("modele_poste.php", "Modèles postes", "modele_poste.php");
		WriteItemMenuG("modele_imprimante.php", "Modèles imprim.", "modele_imprimante.php");
		WriteItemMenuG("intervenant.php", "Intervenants", "intervenant.php");
		WriteBoxMenuGEnd();
		*/
	}
}
?>
						<br>&nbsp;
					</td>
					<td valign="top">





<?php
function get_menubox_titre($titre) {
?>
<div style="margin-top:10px;">
<table align="center" border="0" cellspacing="0" cellpadding="0" class="menubox_table">
	<tr>
		<td colspan="2" class="menubox_titre"><?php echo $titre; ?></td>
	</tr><tr>
		<td class="menubox_item">
<?
}

function get_menubox_end() {
?>
		</td>
	</tr>
</table>
</div>
<?
}

function get_menubox_current($page) {
	if (substr_count($page, substr ($_SERVER['PHP_SELF'], strrpos($_SERVER['PHP_SELF'], "/") +1))) return 'current';
}

function get_menuh_current($page) {
	if (substr_count($page, substr ($_SERVER['PHP_SELF'], strrpos($_SERVER['PHP_SELF'], "/") +1))) 	return 'On';
	else																							return 'Off';
}
?>