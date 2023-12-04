<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

if ($_GET["fichier_attache_a"] == 'demande'){
    WriteTitrePage("Demande d'intervention > Fichiers", "img_titre_tache.gif");
    $id_demande_intervention = ($_GET["id_demande_intervention"]) ? $_GET["id_demande_intervention"] : die("Aucune demande d'intervention passée en paramètre");
    $repertoire_fichier = PATH_DEMANDE_FICHIER;
    $table_file_bdd = $TblDemandeInter_file;
    $id_fk_bdd = "id_demande_tache_fk";
    $id_fk_value = $id_demande_intervention;
}elseif ($_GET["fichier_attache_a"] == 'intervention'){
    WriteTitrePage("Compte-rendu > Fichiers", "img_titre_tache.gif");
    $id_intervention = ($_GET["id_intervention"]) ? $_GET["id_intervention"] : die("Aucun compte-rendu passé en paramètre");
    $repertoire_fichier = PATH_INTERVENTION_FICHIER;
    $table_file_bdd = $TblIntervention_file;
    $id_fk_bdd = "id_intervention_fk";
    $id_fk_value = $id_intervention;
}else{
    WriteTitrePage("Demande > Fichiers", "img_titre_tache.gif");
    die("Paramètres manquants");
}

$id_fichier		= $_GET["id_fichier"];

// validation du formulaire
if (count($_POST) > 0) {
	$nom_fichier 			= $_FILES["nom_fichier"]["name"];
	$intervenant_id = $_SESSION["Id_Intervenant"];
	if ($id_fichier) {
		if ($nom_fichier) $sql_nom_fichier = ", nom_fichier = '".titre_doc($nom_fichier)."'";
		$query = 	"UPDATE ".$table_file_bdd." SET titre_fichier = '".$_POST["titre_fichier"]."'".$sql_nom_fichier.", date_revision = NOW()";
		if (!is_null($intervenant_id)){
			$query .=  ", id_intervenant_fk_modificateur = '".$intervenant_id."'";
		}
		$query .= " WHERE id_fichier = ".$id_fichier;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	} else {
		$query = 	"INSERT INTO ".$table_file_bdd." (".$id_fk_bdd.", titre_fichier, nom_fichier, date_creation";
		if (!is_null($intervenant_id)){
			$query .=  ", id_intervenant_fk_createur ";
		}	
		$query .= " )
				VALUES(".$id_fk_value.", '".$_POST["titre_fichier"]."', '".titre_doc($nom_fichier)."', NOW()";
		if (!is_null($intervenant_id)){
			$query .=  ", '".$intervenant_id."'";
		}
		$query .= " )";	
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_fichier = mysql_insert_id();
	}
	if ($nom_fichier) {
		$path_parts 			= pathinfo($_FILES["nom_fichier"]["name"]);
		$extension				= $path_parts["extension"];
		$nom_fichier_physique 	= $id_fichier.".".$extension;
		if (UploadFile("nom_fichier", $repertoire_fichier, $nom_fichier_physique) == false) die ("le fichier n'a pas été envoyé");
	}
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
window.opener.location.href = window.opener.location.href;
self.close();
//-->
</SCRIPT>
<?
// validation du formulaire
}

if ( $id_fichier != "") {
	$query = "SELECT * FROM ".$table_file_bdd." WHERE id_fichier = ".$id_fichier;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0) {
		$data = mysql_fetch_array($result);
		$titre_fichier	= $data["titre_fichier"];
		$nom_fichier	= $data["nom_fichier"];
		
	} else $MsgErr = "<div align=\"center\" class=\"BOErr\">Erreur</div>";
}
?>

<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
		WriteBoxData2Begin("", "&nbsp;Ajout d'un fichier attaché", "", "", "", "");
?>
		<form method="post" enctype="multipart/form-data" name="frm" id="frm" onSubmit="return CheckForm()">
		<table width="50%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Titre</td>
				<td class="TDFormData"><input type="text" name="titre_fichier" value="<?=$titre_fichier;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Fichier</td>
				<td class="TDFormData"><input type="file" name="nom_fichier"></td>
			</tr>
<?php
if ($nom_fichier) {
?>
			<tr>
				<td class="TDFormTitre">&nbsp;</td>
				<td class="LibelleConnect"><?php echo $nom_fichier; ?></td>
			</tr>
<?
}
?>
		</table>
		<br>
<?
			WriteBTNFormPop($ShortFileName);
?>
		</form>
<?
		WriteBoxData2End();
?>
		</td>
	</tr>
</table>

<div align="center" name="infoenvoi" id="infoenvoi" style="visibility:hidden;position:absolute;top:70px;left:40px;">
<div align="center" class="LibelleConnect" style="background:#fdeabc;border:solid 1px #585858;padding:10px;width:300px;height:70px;margin:2px;">
	<img src="img/sablier.gif" align="absmiddle"> <b>Envoi en cours...</b>
	<br><br>
	Le temps de téléchargement<br>varie selon la taille de votre fichier.
</div>
</div>

<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
function CheckForm()
{
	if (frm.titre_fichier.value == "")
	{
		alert("Merci de saisir un titre pour ce fichier");
		return false;
	}
	document.getElementById("infoenvoi").style.visibility = 'visible';
}
//-->
</SCRIPT>

<? include "inc/bas_pop.php"; ?>

