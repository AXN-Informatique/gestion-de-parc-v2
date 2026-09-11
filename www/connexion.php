<?
/*********************************************D?finition des fonctions de connexion et d?connexion*********************************************/
/*																																				
	1) D?connexion																																
	2) Deconnexion client par administrateur AXN																								
	3) Connexion administrateur AXN (0 : client-utilisateur, 1 : connexion AXN, ++ : doublons)													
	4) client-utilisateur // client administrateur (0 : Mot de passe invalide, 1 : connexion client, ++ : doublons)	  							
	5) axn d?j? connect? se connectant pour un client																						  */
/*
function redirect($page) {
	if (empty($page)) $page = $_SERVER["PHP_SELF"];
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">self.location.href = "<?php echo $page; ?>"</SCRIPT>
<?php
}
*/
// 1)d?connexion
function deconnexion() { session_unset(); session_destroy(); }
// /d?connexion

// 2)d?connexion client par adminsitrateur AXN
function deconnexion_clt(){
	$Log_id_client 					= "0";																		// identifiant client
	$Log_client  					= "Client non choisi";														// nom du client
	$_SESSION["Log_client"] 		= $Log_client;																// mise en session de l'id_client
	$_SESSION["Log_id_client"] 		= $Log_id_client;															// mise en session du nom client
	$_SESSION["Log_ClientComplexe"]	= 0;																			// mode d'utilisation du client (Admin + user ou user seul)
    $_SESSION['role'] = null;
}
// /d?connexion client par adminsitrateur AXN

// 3)Connexion administrateur AXN
function Connexion_axn()
{
	$query = "	SELECT * FROM ".TblIntervenant." WHERE login = '".$_POST["login"]."' AND actif_axn = '1'";
	$result = mysql_query($query) or ERROR(mysql_error());

	$matchCount = 0;
	$dataOfResult = null;

	while ($data = mysql_fetch_array($result)) {
		$decryptedPassword = $data['password'] ? decrypt($data['password']) : null;
		if ($decryptedPassword === $_POST["pass"]) {
			$matchCount++;
			$dataOfResult = $data;
		}
	}

	switch ($matchCount) {
		case 0:
			connexion_clt();
			break;
		case 1:
			$_SESSION["Id_Intervenant"] = $dataOfResult["id_intervenant"];
			$_SESSION["LogProfil"] = "ADM";
			$_SESSION["Log_login"] = "Administrateur";
			$_SESSION["Log_client"] = "Client non choisi";
			$_SESSION["Log_id_client"] = "0";
			$_SESSION['role'] = 1;
			break;
		default:
			ERROR("Ce couple Login/Mot de passe est affect? ? plusieurs intervenants AXN. Contactez l'administrateur AXN.");
			break;
	}
}
// /Connexion administrateur AXN

// 4)Connexion client-utilisateur//client-administrateur
function Connexion_clt(){
	$query2 = "	SELECT * FROM ".TblClient." WHERE (app_login = '".$_POST["login"]."') OR (app_login_adm = '".$_POST["login"]."') AND actif = '1'";
	$result2 = mysql_query($query2) or ERROR(mysql_error());

	$matchCount = 0;
	$dataOfResult = null;

	while ($data = mysql_fetch_array($result2)) {
		$decryptedAppPassword = $data['app_password'] ? decrypt($data['app_password']) : null;
		$decryptedAppPasswordAdmin = $data['app_password_adm'] ? decrypt($data['app_password_adm']) : null;

		if ($decryptedAppPassword === $_POST["pass"] || $decryptedAppPasswordAdmin === $_POST["pass"]) {
			$matchCount++;
			$dataOfResult = $data;
		}
	}

	switch ($matchCount)
	{
		case 0 	:
			//ERROR("Login ou mot de passe non valide");
			redirect("index.php?invalidlogin");
			break;
		case 1 	:
			$data2 = $dataOfResult;
			$data2['app_password'] = decrypt($data2["app_password"]);
			$data2['app_password_adm'] = decrypt($data2["app_password_adm"]);

			if ($data2["app_login"] == $_POST["login"] && $data2["app_password"] == $_POST["pass"])				// Connexion UTILISATEUR CLIENT
			{
				$_SESSION["Log_login"] 		= $data2["app_login"];
				$_SESSION["Log_ClientADM"]	= 0;
                $_SESSION['role']                       = 4;
			}
			elseif ($data2["app_login_adm"] == $_POST["login"] && $data2["app_password_adm"] == $_POST["pass"])	// Connexion ADMINISTRATEUR CLIENT
			{
				$_SESSION["Log_login"] 		= $data2["app_login_adm"];
				$_SESSION["Log_ClientADM"] 	= 1;
                $_SESSION['role']                       = 3;
			}
			$_SESSION["Log_client"]			= $data2["raison_sociale"];
			$_SESSION["Log_id_client"]		= $data2["id_client"];
			$_SESSION["LogProfil"]			= "";
			$_SESSION["Log_ClientComplexe"]	= $data2["client_complexe"];
            if ($data2["client_complexe"] == "0") {
                $_SESSION['role'] = 2;
            }


			// enregistre la connexion du client dans la table log
            $result = mysql_query("SELECT app_login, id_client, raison_sociale FROM t01_client WHERE id_client ='".$_SESSION["Log_id_client"]."'");
            $client = mysql_fetch_array($result);

            $now = new DateTime('now');

            $sql_insert = ("
                INSERT INTO `logs` (`utilisateur_login`, `client_id`, `client_designation`, `created_at`)
                VALUES ('".mysql_real_escape_string($_SESSION["Log_login"])."', '".$client["id_client"]."', '".mysql_real_escape_string($client["raison_sociale"])."', '".$now->format('Y-m-d H:i:s')."')
            ");

            mysql_query($sql_insert) or ERROR(mysql_error()."<br><br>".$sql_insert);

			break;
		default	:
			// ne devrait plus arriver ici depuis l'ajout du d?clancheur before_update_t01_client
			ERROR("Ce couple Login/Mot de passe est affect? ? plusieurs clients. Contactez Val?rie ou Sylvain R. (probl?me d?clancheur SQL before_update_t01_client).");
			break;
	}
}
// /Connexion client-utilisateur//client-administrateur

// 5)axn d?j? connect? se connectant pour un client
function connexion_axn_client(){
	$Log_id_client 					= $_GET["connect_client"];													// identifiant client
	$Log_client  					= GetUnicData(TblClient, "id_client = ".$Log_id_client, "raison_sociale");	// nom du client
	unset($_SESSION["Log_client"]);
	unset($_SESSION["Log_id_client"]);
	unset($_SESSION["Log_ClientComplexe"]);
	$_SESSION["Log_client"] 			= $Log_client;																// mise en session de l'id_client
	$_SESSION["Log_id_client"] 		= $Log_id_client;															// mise en session du nom client
	$_SESSION["Log_ClientComplexe"]	= GetUnicData(TblClient, "id_client = ".$Log_id_client, "client_complexe");// mode d'utilisation du client (Admin + user ou user seul)
}
// /axn d?j? connect? se connectant pour un client

/**********************************************************************************************************************************************/




/***************************************************************************** Programme  *****************************************************/
$LogProfil = (isset($_SESSION["LogProfil"]) ? $_SESSION["LogProfil"] : '');
?>
<?php
//  1)d?connexion
if (isset($_GET["log"]) && $_GET["log"] == "delog"){
	deconnexion();
	redirect();
}
// /1)d?connexion

//  2)d?connexion client par adminsitrateur AXN puis redirection page d'accueil AXN administrateur
if (isset($_GET["deconnect_client"]) && $_GET["deconnect_client"] == "delog" && $LogProfil == "ADM"){
	deconnexion_clt();
	redirect();
}
// /2)d?connexion client par adminsitrateur AXN puis redirection page d'accueil AXN administrateur

//  3)connexion administrateur AXN
if (isset($_POST["login"]) && $_POST["login"] != ""){
	Connexion_axn();
	redirect();
}
// /3)connexion administrateur AXN

//  5)administrateur d?j? connect? se connectant pour un client
if (isset($_GET["connect_client"]) && $_GET["connect_client"] != "" && $LogProfil == "ADM"){
	deconnexion_clt();
	connexion_axn_client();
	if ($_GET["id_demande_tache"]) 	redirect("clt_tache.php?id_demande_tache=".$_GET["id_demande_tache"]."&id_intervention=".$_GET["id_intervention"]);
	elseif ($_GET["id_intervention"]) 	redirect("clt_tache.php?id_demande_tache=".$_GET["id_demande_tache"]."&id_intervention=".$_GET["id_intervention"]);
	else					redirect();
	//redirect("index.php");
}
// /5)administrateur d?j? connect? se connectant pour un client

//  Erreur
if (isset($_GET["err"]) && $_GET["err"] == "log"){ERROR("Un probl?me de connexion est survenu.<br>Votre login est incorrect ou votre session a expir?e.<br><br>Merci de vous reconnecter.");}
// /Erreur

/************************************************************************* FIN Programme  *****************************************************/
?>