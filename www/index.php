<?
/*if ($_SESSION["LogProfil"] != "ADM"){
	header("location: index_maintenance.php");
}*/
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

// Maintenance site
//include "inc/maintenance.php";
//Fin Maintenance site
?>
<br>
<table border="0" width="95%" cellspacing="0" cellpadding="0" align="center">
	<tr>
		<td valign="top">

<?
/*																			
1)	Si la variables "Log_login" n'est pas vide alors						
2)		Si connecté en tant que client ou Admin AXN avec client choisi 		
3) 			Si Admin AXN et que l'on affiche la liste						
				Alors Affiche liste des clients (index.liste_clt.php)		
				sinon Affiche renseignement clients (index.client.php)		
4)		Sinon Connecté en tant qu'administrateur sans choix de client		
		Alors Affiche la liste des clients (index.liste_clt.php)			
		Et Affiche la listes des demandes d'interventions (index.axn.php) 	
5)	Sinon Affiche le formulaire de connexion							  */
if (!empty($_SESSION["Log_login"]))//	1
{
	if ($LogProfil == "" || $LogProfil == "ADM" && $Log_id_client != "0" && $Log_id_client != 0 && $Log_id_client != "")//	2
	{
		if ($LogProfil == "ADM" && $_GET['liste'] == "oui"){include "index.liste_clt.php";}//	3
		else{include "index.client.php";}
	}else{//	4
		include "index.liste_clt.php";
		include "index.axn.php";
	}
}
else{include "index.formulaire_connexion.php";}//	5
?>
			<br>
		</td>
	</tr>
</table>

<? include "inc/bas.php"; ?>
