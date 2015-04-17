<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

WriteTitrePage("Procédures > Fichiers", "img_titre_procedure.gif");

$id_procedure 	= ($_GET["id_procedure"]) ? $_GET["id_procedure"] : die("Aucune procédure passée en paramètre");
$id_fichier		= $_GET["id_fichier"];

// validation du formulaire
if (count($_POST) > 0) {
//if (!empty($_POST["titre_fichier"])) {
	$nom_fichier 			= $_FILES["nom_fichier"]["name"];
	if ($id_fichier) {
		if ($nom_fichier) $sql_nom_fichier = ", nom_fichier = '".titre_doc($nom_fichier)."'";
		$query = 	"UPDATE ".$TblProcedure_file." SET titre_fichier = '".$_POST["titre_fichier"]."'".$sql_nom_fichier.", date_revision = NOW(), id_intervenant_fk_modificateur = ".$_SESSION["Id_Intervenant"]." 
					 WHERE id_fichier = ".$id_fichier;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	} else {
		$query = 	"INSERT INTO ".$TblProcedure_file." (id_procedure_fk, titre_fichier, nom_fichier, date_creation, id_intervenant_fk_createur)
					 VALUES(".$id_procedure.", '".$_POST["titre_fichier"]."', '".titre_doc($nom_fichier)."', NOW(), ".$_SESSION["Id_Intervenant"].")";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_fichier = mysql_insert_id();
	}
	if ($nom_fichier) {
		$path_parts 			= pathinfo($_FILES["nom_fichier"]["name"]);
		$extension				= $path_parts["extension"];
		$nom_fichier_physique 	= $id_fichier.".".$extension;
		if (UploadFile("nom_fichier", PATH_PROCEDURE_FICHIER, $nom_fichier_physique) == false) die ("le fichier n'a pas été envoyé");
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
	$query = "SELECT * FROM ".$TblProcedure_file." WHERE id_fichier = ".$id_fichier;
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
		WriteBoxData2Begin("", "&nbsp;Ajout d'un fichier attaché à une procédure", "", "", "", "");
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

