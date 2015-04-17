<?
//if (ini_get("session.auto_start") == 0) { ini_set("session.auto_start") = true; }
//session_start();
include "config.php";
include "connexion.php";
?>

<html>
<head>
	<title><?=$CST_PageTitle;?></title>
    <script language="javascript" src="inc/script.js"></script>
	<LINK rel="stylesheet" href="css/main.css" type="text/css">
</head>

<body leftmargin="0" topmargin="0">

<table width="1000" border="0" height="100%" cellspacing="0" cellpadding="0">
	<tr>
		<td height="100%" valign="top">
			<table width="100%" border="0" cellspacing="0" cellpadding="0" style="border-bottom:solid 1px #36A828;">
				<tr>
					<td style="cursor:hand;" title="Accueil" onclick="self.location.href='index.php'"><img src="img/logo2.gif" alt="Accueil" border="0"></td>
					<td class="FondHaut1" align="right" valign="bottom">
						<table width="100%" border="0" cellspacing="0" cellpadding="0">
							<tr>
								<td align="right" style="font-family:Trebuchet MS,Verdana,Arial;f-ont-size:18px;font-weight:bold;color:#FFFFFF;">
<?
if ($LogProfil == "ADM") { echo ":: Session administrateur AXN ::"; }
elseif (session_is_registered(Log_login))
{
	if ($Log_ClientADM == 0) { echo ":: Session client Utilisateur ::"; }
	else 					 { echo ":: Session client Administrateur ::"; }
}
?>
									
								</td>
							</tr><tr>
								<td><?= spacer(1, 68) ?></td>
							</tr>
						</table>
<?
if (session_is_registered(Log_login))
{
?>
						<table _width="100%" border="0" cellspacing="0" cellpadding="0" background="img/bg_MenuHaut.gif" style="border-style:solid;border-width: 1 0 0 0;border-color: #C6C4C4 #C6C4C4 #C6C4C4 #C6C4C4;">
							<tr>
								<td class="BoutonMenu3Off" onMouseOver="this.className='BoutonMenu3On'" onMouseOut="this.className='BoutonMenu3Off'" nowrap onclick="alert('En cours de réalisation')">
									<img src="img/ico_btn_compte.gif" align="absmiddle">&nbsp;Mon compte
								</td>
								<td style="color:#C6C4C4;">|</td>
								<td class="BoutonMenu3Off" onMouseOver="this.className='BoutonMenu3On'" onMouseOut="this.className='BoutonMenu3Off'" nowrap onclick="alert('En cours de réalisation')">
									<img src="img/ico_btn_contrat.gif" align="absmiddle">&nbsp;Mon contrat
								</td>
								<td style="color:#C6C4C4;">|</td>
								<td class="BoutonMenu3Off" onMouseOver="this.className='BoutonMenu3On'" onMouseOut="this.className='BoutonMenu3Off'" nowrap onclick="self.location.href='contacts_axn.php'">
									<img src="img/ico_btn_users_axn.gif" align="absmiddle">&nbsp;Contacts AXN
								</td>
							</tr>
						</table>
<?
}
?>
					</td>
					<td class="FondHaut2" width="100%" valign="top">
						<table width="100%" border="0" align="right" cellspacing="0" cellpadding="0">
							<tr>
								<td valign="top" style="padding-top:4px;padding-right:4px;">
								<form action="index.php" method="post" name="frmConnect">
<?
						WriteBoxMenuGBegin("", "right");
						if (session_is_registered(Log_login))
						{
?>
									<table border="0" cellspacing="2" cellpadding="0" width="100%">
										<tr>
											<td colspan="2"><?= spacer(120, 1) ?></td>
										</tr><tr>
											<td class="LibelleConnect"><img src="img/ico_fiche_client.gif"></td>
											<td class="LibelleConnect2" width="100%">
<?
							if ($Log_ClientADM == 0) { echo $Log_client." - Utilisateur"; }
							else 					 { echo $Log_client." - Administrateur"; }
?>
											</td>
										</tr>
									</table>
<?
						}
						else		// aucune connexion
						{
?>
									<!-- <table border="0" cellspacing="2" cellpadding="0" width="100%">
										<tr>
											<td class="LibelleConnect">Login</td>
											<td><input type="text" class="inputConnect" name="login"></td>
											<td>&nbsp;</td>
										</tr><tr>
											<td class="LibelleConnect">Password</td>
											<td><input type="password" class="inputConnect" name="pass"></td>
											<td><input type="image" _class="BTNFlecheOff" src="img/btn_go_off.gif" alt="Connexion" onMouseOver="this.src='img/btn_go_on.gif'" onMouseOut="this.src='img/btn_go_off.gif'" style="cursor:hand;" onclick="frmConnect.submit()"></td>
										</tr>
									</table> -->
									<table border="0" cellspacing="2" cellpadding="0" width="100%">
										<tr>
											<td class="LibelleConnect">En vous connectant à l'Extranet de Gestion de Parc AXN, vous gérez au mieux votre parc informatique.</td>
										</tr>
									</table>
<?
						}
						WriteBoxMenuGEnd();
?>
								</form>
								</td>
							</tr><tr>
								<td valign="bottom">
<?
if (session_is_registered(Log_login))
{
?>
									<table align="right" border="0" cellspacing="0" cellpadding="0">
										<tr>
											<td><?= spacer(1, 30) ?></td>
											<td valign="bottom"><img src="img/btn_home3_on.gif" onMouseOver="this.src='img/btn_home3_over.gif'" onMouseOut="this.src='img/btn_home3_on.gif'" alt="Retour accueil" border="0" class="imgClick" onclick="self.location.href='index.php'"></td>
											<td valign="bottom"><img src="img/deconnexion3_on.gif" onMouseOver="this.src='img/deconnexion3_over.gif'" onMouseOut="this.src='img/deconnexion3_on.gif'" alt="Se déconnecter" border="0" class="imgClick" onclick="self.location.href='index.php?log=delog'"></td>
										</tr>
									</table>
<?
}
else { echo "&nbsp;"; }
?>
								</td>
							</tr><tr>
								<td>
<?
if (session_is_registered(Log_login))
{
?>
						<table width="100%" border="0" cellspacing="0" cellpadding="0" background="img/bg_MenuHaut.gif" style="border-style:solid;border-width: 1 0 0 0;border-color: #C6C4C4 #C6C4C4 #C6C4C4 #C6C4C4;">
							<tr>
								<!-- <td class="BoutonMenu3Off" style="cursor:default;"><?//= spacer(1, 19) ?></td> -->
								<td style="color:#C6C4C4;">|</td>
								<td style="font-weight:bold;" class="BoutonMenu3Off" onMouseOver="this.className='BoutonMenu3On'" onMouseOut="this.className='BoutonMenu3Off'" nowrap onclick="window.open('http://www.axn.fr')">
									<img src="img/ico_deconnexion_1.gif" align="absmiddle">&nbsp;www.axn.fr
								</td>
								<td width="100%">&nbsp;</td>
							</tr>
						</table>
<?
}
?>
								</td>
							</tr>
						</table>
<?
//if (session_is_registered(login))
//{
?>
						<table width="100%" border="0" cellspacing="0" cellpadding="0" <?if (session_is_registered(login)){?>background="img/bg_MenuHaut.gif" style="border-style:solid;border-width: 1 0 0 0;border-color: #C6C4C4 #C6C4C4 #C6C4C4 #C6C4C4;"<?}?>>
							<tr>
								<td style="color:#C6C4C4;">&nbsp;</td>
							</tr>
						</table>
<?
//}
?>
					</td>
					<!-- <td bgcolor="#36A828"><?= spacer(5, 1) ?></td> -->
				</tr>
			</table>
			
			<table border="0" width="100%" cellspacing="0" cellpadding="0" _height="100%">
				<tr>
					<td bgcolor="#36A828"><?= spacer(1, 600) ?></td>
					<td valign="top" background="img/bg_gauche.gif" width="180" _style="border:solid 1px red;">
						<br>
<?
if (session_is_registered(Log_login))
{
						if ($LogProfil == "ADM")
						{
						WriteBoxMenuGBegin("", "center");
?>
						<table border="0" cellspacing="02" cellpadding="0">
							<tr>
								<td class="LibelleConnect2">Se connecter en tant que</td>
							</tr><tr>
								<td class="LibelleConnect" align="right" nowrap><img src="img/ico_fiche_client.gif" align="absmiddle">
									<select name="connect_client" style="font-size:10px">
										<option value="">Choisissez un client</option>
										<option value="">--------------------</option>
<?
		$query = "SELECT * FROM ".$TblClient." ORDER BY raison_sociale";
		$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		while ($data = mysql_fetch_array($result))
		{
			$NomClient = $data["raison_sociale"];
			if (strlen($NomClient) > 15) { $NomClient = substr($NomClient, 0, 12)."..."; }
			if ($data["id_client"] == $Log_id_client) { $Selected = " selected"; } else { $Selected = ""; }
?>
										<option value="<?= $data["id_client"]; ?>"<?=$Selected;?>><?= $NomClient; ?></option>
<?
		}
?>
									</select>
								 </td>
							</tr><tr>
								<td class="LibelleConnect" align="right"><input type="button" name="submit" value="    Connexion" class="BTNConnectOff" onMouseOver="this.className='BTNConnectOver';" onMouseOut="this.className='BTNConnectOff';" onclick="if(connect_client.value != ''){self.location.href='index.php?connect_client='+connect_client.value}else{alert('Veuillez choisir un client pour vous connecter.')}"></td>
							</tr>
						</table>
<?
							if ($Log_id_client != "0" && $Log_id_client != 0 && $Log_id_client != "")
							{
								WriteItemMenuG("index.php?connect_client=delog", "Déconnexion client", "");
							}
							WriteBoxMenuGEnd();
						}
						if ($Log_id_client != "0" && $Log_id_client != 0 && $Log_id_client != "")
						{
							WriteBoxMenuGBegin(1, "center");
							WriteItemMenuG("clt_poste_lst.php", "Postes", "clt_poste_lst.php, clt_poste_frm.php");
							//WriteItemMenuG2("ico_tache_poste.gif", "clt_poste_lst.php", "Postes");
							//WriteItemMenuG2("ico_tache_imprimante.gif", "clt_imprimante.php", "Imprimantes");
							WriteItemMenuG("clt_imprimante.php", "Imprimantes", "clt_imprimante.php");
							WriteItemMenuG("clt_element_reseau.php", "Éléments réseau", "clt_element_reseau.php");
							WriteItemMenuG("clt_logiciel.php", "Logiciels client", "clt_logiciel.php");
							WriteItemMenuG("clt_utilisateur.php", "Utilisateurs", "clt_utilisateur.php");
							WriteItemMenuG("clt_service.php", "Services", "clt_service.php");
							WriteItemMenuG("clt_tache.php", "Interventions", "clt_tache.php");
							WriteBoxMenuGEnd();
							
							WriteBoxMenuGBegin(3, "center");
							WriteItemMenuG("edit_temp.php", "Postes", "");
							WriteItemMenuG("edit_temp.php", "Imprimantes", "");
							WriteItemMenuG("edit_temp.php", "Cartes/débit", "");
							WriteItemMenuG("edit_temp.php", "Écrans/taille", "");
							WriteItemMenuG("edit_temp.php", "Licences", "");
							WriteItemMenuG("edit_temp.php", "Services", "");
							WriteItemMenuG("edit_temp.php", "Protocoles", "");
							WriteItemMenuG("edit_temp.php", "Processeurs", "");
							WriteItemMenuG("edit_temp.php", "Adresses IP", "");
							WriteBoxMenuGEnd();
						}
						
						if ($LogProfil == "ADM")
						{
							echo "<br><br>";
							WriteBoxMenuGBegin(2, "center");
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
?>
							<br>
							<table width="100%" border="0" cellspacing="02" cellpadding="0" align="center">
								<tr>
									<td><a href="img/principe.mht" target="_blank"><img src="img/mht.gif" align="absmiddle" border="0" alt=""></a></td>
									<td align="top"><a href="img/principe.mht" target="_blank">Principe de demande d'intervention<br>(réservé AXN)</a></td>
								</tr><tr>
									<td><br><a href="clt_tache_print.php" target="_blank"><img src="img/fiche_inter_vierge.gif" align="absmiddle" border="01" alt=""></a></td>
									<td align="top"><br><a href="clt_tache_printt" target="_blank">Demande d'intervention vièrge</a></td>
								</tr>
							</table>
							
<?
						}
}
?>						
					</td>
					<td valign="top" _style="border:solid 1px red;">
						<!-- <table width="100%" border="0" cellspacing="0" cellpadding="0" _height="100%">
							<tr>
								<td valign="top" style="height:100%;"> -->
