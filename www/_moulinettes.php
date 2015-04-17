<?
include "inc/haut.php";
?>

<?
if ($_GET["mode"] == "num_tache_client")
{
	$query = "SELECT * FROM ".$TblTache." ORDER BY id_client_fk, id_tache";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		$num_tache_client = GetUnicData($TblTache, " id_client_fk = ".$data["id_client_fk"], "MAX(num_tache_client)") + 1;
		$query_Upd = "UPDATE ".$TblTache." SET num_tache_client = ".$num_tache_client." WHERE id_tache = ".$data["id_tache"];
		//$query_Upd = "UPDATE ".$TblTache." SET num_tache_client = 0 WHERE id_tache = ".$data["id_tache"];
		mysql_query($query_Upd) or ERROR(mysql_error()."<br><br>".$query_Upd);
		echo "<br><br>".$query_Upd. " (".$data["id_client_fk"].")";
	}
}
?>

<?
if ($_GET["mode"] == "validation_adm_client")
{
	$query = "SELECT * FROM ".$TblClient." WHERE client_complexe = 0 ORDER BY id_client";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		$query_Upd = "UPDATE ".$TblTache." SET validation_adm_client = 1 WHERE id_client_fk = ".$data["id_client"];
		mysql_query($query_Upd) or ERROR(mysql_error()."<br><br>".$query_Upd);
		echo "<br><br>".$query_Upd;
	}
}
?>

<?
if ($_GET["mode"] == "intervenant_taches")
{
	$query = "SELECT * FROM ".$TblTache." ORDER BY id_tache";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if (is_null($data["id_intervenant_fk"])) { $id_intervenant_fk = "NULL"; } else { $id_intervenant_fk = $data["id_intervenant_fk"] ;}
		$query_Insert = "INSERT INTO ".$TblInterTache." (id_intervenant_fk, id_tache_fk) VALUES(".$id_intervenant_fk.", ".$data["id_tache"].")";
		mysql_query($query_Insert) or ERROR(mysql_error()."<br><br>".$query_Insert);
		echo "<br><br>".$query_Insert;
	}
}
?>

<?
if ($_GET["mode"] == "etat_tache")
{
	$query = "SELECT * FROM ".$TblTache." ORDER BY id_tache";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if ($data["id_etat_fk"] == "") {$id_etat_fk = 'NULL';} else {$id_etat_fk = $data["id_etat_fk"];}
		$query_Upd = "UPDATE t95_demande_tache SET id_etat_fk = ".$id_etat_fk." WHERE id_tache = ".$data["id_tache"];
		mysql_query($query_Upd) or ERROR(mysql_error()."<br><br>".$query_Upd);
		echo "<br><br>".$query_Upd;
	}
}
?>

<?
if ($_GET["mode"] == "num_inter_tache")
{
	$query = "SELECT * FROM t96_intervention ORDER BY id_intervention";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if ($data["num_intervention_demande"] == "") {
			$query_Upd = "UPDATE t96_tache SET num_intervention_demande = 1 WHERE id_intervention = ".$data["id_intervention"];
			mysql_query($query_Upd) or ERROR(mysql_error()."<br><br>".$query_Upd);
			echo "<br><br>".$query_Upd;
		}
	}
}
?>

<?
if ($_GET["mode"] == "tps_total")
{
	$query = "SELECT * FROM ".$TblTache." ORDER BY id_tache";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if ($data["temps"] != "" || $data["temps"] != 'NULL' || !isnull($data["temps"])) {			
			$query_Upd = "UPDATE t95_demande_intervention SET temps_total = '".$data["temps"]."' WHERE id_demande_tache = ".$data["id_tache"];
			mysql_query($query_Upd) or ERROR(mysql_error()."<br><br>".$query_Upd);
			echo "<br><br>".$query_Upd;
			$query_Upd = "UPDATE t96_intervention SET temps_intervention = '".$data["temps"]."' WHERE id_intervention = ".$data["id_tache"];
			mysql_query($query_Upd) or ERROR(mysql_error()."<br><br>".$query_Upd);
			echo "<br><br>".$query_Upd;
		}
	}
}
?>

<?
if ($_GET["mode"] == "scission")
{
	$query = 	"DROP TABLE IF EXISTS `t95_demande_intervention`";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	
	$query = 	"CREATE TABLE `t95_demande_intervention` (
				`id_demande_tache` int(11) NOT NULL auto_increment,
				`titre` varchar(205) default NULL,
				`id_client_fk` int(11) default NULL,
				`num_tache_client` int(11) default NULL,
				`id_poste_fk` int(11) default NULL,
				`id_imprimante_fk` int(11) default NULL,
				`id_element_reseau_fk` int(11) default NULL,
				`date_demande` date default NULL,
				`demandeur` varchar(50) default NULL,
				`id_service_fk` int(11) default NULL,
				`num_affaire` varchar(100) default NULL,
				`lieu_intervention` varchar(250) default NULL,
				`site_geographique` varchar(250) default NULL,
				`probleme` varchar(50) NOT NULL default '',
				`description_tache` text,
				`validation_adm_client` int(11) NOT NULL default '0',
				`demandeur_axn` varchar(250) default NULL,
				`temps_total` time NOT NULL default '00:00:00',
				`id_etat_fk` int(11) default NULL,
				PRIMARY KEY  (`id_demande_tache`)
				)";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	
	$query = 	"DROP TABLE IF EXISTS `t96_intervention`";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	
	$query = 	"CREATE TABLE `t96_intervention` (
				`id_intervention` int(11) NOT NULL auto_increment,
				`id_demande_tache_fk` int(11) NOT NULL,
				`num_intervention_demande` int(11) default NULL,
				`date_realisation` date default NULL,
				`sujet` varchar(20) default NULL,
				`id_client_logiciel_fk` int(11) default NULL,
				`sujet_install` int(11) NOT NULL default '0',
				`sujet_maintenance` int(11) NOT NULL default '0',
				`sujet_formation` int(11) NOT NULL default '0',
				`compte_rendu` text,
				`temps_intervention` time default NULL,
				`temps_trajet` time default NULL,
				`pieces_vente` varchar(250) default NULL,
				`commentaire_axn` text,
				`id_site_fk` int(11) NOT NULL,
				`id_cm_fk` int(11) default NULL,
				PRIMARY KEY  (`id_intervention`)
				)";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	
	$query = "SELECT * FROM ".$TblTache." ORDER BY id_tache";
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		$query_Upd = 	'INSERT INTO t95_demande_intervention (
						id_demande_tache,
						titre, 
						id_client_fk, 
						num_tache_client, 
						id_poste_fk, 
						id_imprimante_fk, 
						id_element_reseau_fk, 
						date_demande, 
						demandeur, 
						id_service_fk, 
						num_affaire, 
						lieu_intervention, 
						site_geographique, 
						probleme, 
						description_tache, 
						validation_adm_client, 
						demandeur_axn, 
						temps_total,
						id_etat_fk)
						VALUES(
						"'.$data["id_tache"].'",
						"'.htmlentities($data["titre"]).'",
						"'.$data["id_client_fk"].'",
						"'.$data["num_tache_client"].'",
						"'.$data["id_poste_fk"].'",
						"'.$data["id_imprimante_fk"].'",
						"'.$data["id_element_reseau_fk"].'",
						"'.$data["date_demande"].'",
						"'.htmlentities($data["demandeur"]).'",
						"'.$data["id_service_fk"].'",
						"'.$data["num_affaire"].'",
						"'.htmlentities($data["lieu_intervention"]).'",
						"'.htmlentities($data["site_geographique"]).'",
						"'.htmlentities($data["probleme"]).'",
						"'.htmlentities($data["description_tache"]).'",
						"'.$data["validation_adm_client"].'",
						"'.htmlentities($data["demandeur_axn"]).'",
						"'.$data["temps"].'",
						"'.$data["id_etat_fk"].'"
						)';
		mysql_query($query_Upd) or ERROR(mysql_error()."<br><br>".$query_Upd);
		echo "<br><br>".$query_Upd;
		$query_Upd = 	'INSERT INTO t96_intervention (
						id_intervention,
						id_demande_tache_fk,
						num_intervention_demande,
						date_realisation,
						sujet,
						id_client_logiciel_fk,
						sujet_install,
						sujet_maintenance,
						sujet_formation,
						compte_rendu,
						temps_intervention,
						temps_trajet,
						pieces_vente,
						commentaire_axn,
						id_site_fk,
						id_cm_fk)
						VALUES (
						"'.$data["id_tache"].'",
						"'.$data["id_tache"].'",
						"1",
						"'.$data["date_realisation"].'",
						"'.htmlentities($data["sujet"]).'",
						"'.$data["id_client_logiciel_fk"].'",
						"'.$data["sujet_install"].'",
						"'.$data["sujet_maintenance"].'",
						"'.$data["sujet_formation"].'",
						"'.htmlentities($data["compte_rendu"]).'",
						"'.$data["temps"].'",
						"NULL",
						"'.htmlentities($data["pieces_vente"]).'",
						"'.htmlentities($data["commentaire_axn"]).'",
						"NULL",
						"NULL"
						)';
		mysql_query($query_Upd) or ERROR(mysql_error()."<br><br>".$query_Upd);
		echo "<br><br>".$query_Upd;
	}
}
?>


<br><br>
<a href="?mode=num_tache_client">Mise à jour des numéros de tâche par client</a>
<br><br>
<a href="?mode=validation_adm_client">Mise à jour des validation pour clients simple utilisateur</a>
<br><br>
<a href="?mode=intervenant_taches">Mise à jour des intervenant des tâches</a>
<br><br>
<a href="?mode=etat_tache">Mise à jour états des tâches</a>
<br><br>
<a href="?mode=num_inter_tache">Mise à jour des numéros d'intervention par tâche</a>
<br><br>
<a href="?mode=tps_total">Mise à jour du temps total par tâche</a>
<br><br>
<a href="?mode=scission">Copie de t99_tache dans t95_demande_intervention et t96_intervention</a>

<? include "inc/bas.php"; ?>