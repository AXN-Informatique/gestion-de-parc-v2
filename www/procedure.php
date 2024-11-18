<?
include_once "inc/config.php";
/*
 * On vérifie que la procédure appartient au client connecté
 */
if ($_GET["id_procedure"] && $LogProfil != "ADM"){
    if (getrecordcount($TblProcedure, "id_client_fk =".$Log_id_client." AND id_procedure=".$_GET["id_procedure"])==0){
        header('Location:/' );
        return;
    }
}
/****/

$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Procédures client", "img_titre_procedure.gif");

$id_procedure = $_GET["id_procedure"];

if ($Log_id_client == 0) {
	//die("Vous devez vous connecter à un client pour gérer ses procédures");
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
alert("Vous devez vous connecter à un client pour gérer ses procédures");
self.location.href = "index.php";
//-->
</SCRIPT>
<?
}

// suppression fichier
if ($_GET["mode"] == "supprimer_fichier") {
	$sql 	= "SELECT * FROM ".$TblProcedure_file." WHERE id_fichier = ".$_GET["id_fichier"];
	$result	= mysql_query($sql);
	if (mysql_num_rows($result) > 0) {
		$path_parts = pathinfo(mysql_result($result, 0, "nom_fichier"));
		$extension	= $path_parts["extension"];
		if (unlink(PATH_PROCEDURE_FICHIER.mysql_result($result, 0, "id_fichier").".".$extension) === false) die("<br>suppression de <b>".PATH_PROCEDURE_FICHIER.mysql_result($result, 0, "id_fichier").".".$extension."</b> impossible");
		mysql_query("DELETE FROM ".$TblProcedure_file." WHERE id_fichier = ".$_GET["id_fichier"]);
	}
	$RedirectFile = $ShortFileName."?id_procedure=".$id_procedure;
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "<?=$RedirectFile;?>";
//-->
</SCRIPT>
<?
}
// suppression fichier


// validation du formulaire
if ($_POST["titre_procedure"] != "")
{
	//if ($_POST["id_editeur_fk"] == "") { $id_editeur_fk = "NULL"; } else { $id_editeur_fk = $_POST["id_editeur_fk"]; }
	if ($_POST["visible_client"] == "") { $visible_client = "0"; } else { $visible_client = "1"; }

    $description = encrypt(stripslashes($_POST["description"]));

	// mise à jour
	if ( $id_procedure != "")
	{
		$query = 	"UPDATE ".$TblProcedure." SET id_client_fk = ".$Log_id_client.", titre_procedure = '".$_POST["titre_procedure"]."', description = '".$description."', 
					visible_client = '".$visible_client."', date_revision = NOW(), id_intervenant_fk_modificateur = ".$_SESSION["Id_Intervenant"]." 
					WHERE id_procedure = ".$id_procedure;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblProcedure." (id_client_fk, titre_procedure, description, visible_client, date_creation, id_intervenant_fk_createur)
					 VALUES(".$Log_id_client.", '".$_POST["titre_procedure"]."', '".$description."', '".$visible_client."', NOW(), ".$_SESSION["Id_Intervenant"].")";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_procedure = mysql_insert_id();
		
		$RedirectFile = $FileName."id_procedure=".$id_procedure;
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

if ( $id_procedure != "")
{
	$query = "SELECT * FROM ".$TblProcedure." WHERE id_procedure = ".$id_procedure;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_procedure 					= $data["id_procedure"];
		$titre_procedure 				= $data["titre_procedure"];
		$id_client_fk 					= $data["id_client_fk"];
		$description 					= $data["description"] ? decrypt($data["description"]) : '';
		$visible_client 				= $data["visible_client"];
		$date_creation 					= $data["date_creation"];
		$id_intervenant_fk_createur 	= $data["id_intervenant_fk_createur"];
		$date_revision 					= $data["date_revision"];
		$id_intervenant_fk_modificateur = $data["id_intervenant_fk_modificateur"];
		
		if ($date_creation) $date_creation = dateUStoFR($date_creation);
		if ($date_revision) $date_revision = dateUStoFR($date_revision);
		if ($id_intervenant_fk_createur) $createur = GetUnicData($TblIntervenant, "id_intervenant = ".$data["id_intervenant_fk_createur"], "CONCAT(prenom, ' ', nom)");
		if ($id_intervenant_fk_modificateur) $modificateur = GetUnicData($TblIntervenant, "id_intervenant = ".$data["id_intervenant_fk_modificateur"], "CONCAT(prenom, ' ', nom)");
		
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

<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'une procédure client", "", "ico_new.gif", "Nouvelle procédure", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<!-- <tr>
				<td class="TDFormTitre">Client</td>
				<td class="TDFormData"><?php echo $Log_client; ?></td>
			</tr> -->
			<tr>
				<td class="TDFormTitre">Titre de la procédure</td>
				<td class="TDFormData"><input type="text" name="titre_procedure" size="53" value="<?=$titre_procedure;?>" class="<?=$ClassForm;?>" <?=$ReadOnly;?>></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Description <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
				<td class="TDFormData">
					<table width="100%" border="0" cellspacing="0" cellpadding="0">
						<tr>
							<td>
                                <textarea cols="40" rows="10" id="description" name="description" data-hide class="<?=$ClassForm;?>" <?=$ReadOnly;?>><?=$description;?></textarea>
                            </td>
							<td _class="Description" class="TDFormData" width="100%" valign="bottom" style="padding-left:10px;">
<?php
if ($id_procedure) {
?>
								<div style="margin-bottom:80px;"><a href="javascript:return description_print();" onclick();><img src="img/ico_tache_imprimante.gif" align="absmiddle" border="0"> Imprimer...</a></div>
<?php
}
?>								
								Créée le : <span class="LibelleConnect"><?php echo $date_creation; ?></span><br>
								Par : <span class="LibelleConnect"><?php echo $createur; ?></span><br><br>
								Modifiée le : <span class="LibelleConnect"><?php echo $date_revision; ?></span><br>
								Par : <span class="LibelleConnect"><?php echo $modificateur; ?></span>
							</td>
						</tr>
					</table>
				</td>
			</tr>
<?
if ($ReadOnly == "") {
?>
			<tr>
				<td class="TDFormTitre">Procédure visible au client</td>
				<td class="TDFormData"><input type="checkbox" name="visible_client" value="1"<? if($visible_client == "1") { ?> checked<? } ?>></td>
			</tr>
<?php
}
if ($id_procedure) {
?>
			<tr>
				<td class="TDFormTitre" valign="top">
					Fichiers attachés
<?
	if ($ReadOnly == "") {
?>

					<div style="margin-top:10px;margin-left:10px;">
					<a href="javascript:popup('procedure_fichier_pop.php?id_procedure=<?php echo $id_procedure; ?>', 'pop_AddTo_CommonData', 'yes', 400, 220, 'yes', 1)"><img src="img/folder2.gif" align="absmiddle" border="0">&nbsp;Ajouter un fichier</a>
					</div>
<?php
	}
?>
				</td>
				<td class="TDFormData">
<?php
	$sql_files 		= "SELECT * FROM ".$TblProcedure_file." WHERE id_procedure_fk = ".$id_procedure." ORDER BY titre_fichier";
	$result_files	= mysql_query($sql_files);
	if (mysql_num_rows($result_files) == 0) echo 'Aucun fichier';
	else {
		echo '<table _width="100%" border="0" cellspacing="01" cellpadding="01" class="LibelleConnect">';
		while ($files = mysql_fetch_array($result_files)) {
			$path_parts = pathinfo($files["nom_fichier"]);
			$extension	= $path_parts["extension"];
?>
						<tr>
<?
			if ($ReadOnly == "") {
?>
							<td valign="top"><img src="img/ico_modif.gif" class="ImgClick" alt="Modifier" onclick="popup('procedure_fichier_pop.php?id_procedure=<?php echo $id_procedure; ?>&id_fichier=<?php echo $files["id_fichier"]; ?>', 'pop_AddTo_CommonData', 'yes', 400, 220, 'yes', 1)"></td>
							<td valign="top"><a href="?id_procedure=<?php echo $id_procedure; ?>&id_fichier=<?php echo $files["id_fichier"]; ?>&mode=supprimer_fichier" onclick="return confirm('Supprimer définitivement le fichier ?');"><img src="img/ico_trash.gif" alt="Supprimer" border="0"></a></td>
<?php
			}
?>
                            <td>
								<a href="procedure_fichier_telechargement.php?id_procedure=<?php echo $id_procedure; ?>&id_fichier=<?php echo $files["id_fichier"]; ?>&mode=telecharger_fichier"><?php echo $files["titre_fichier"]; ?></a>
								<span style="color:#585858">(<?php echo $files["nom_fichier"]; ?>)</span>
							</td>
						</tr>
<?php
		}
		echo '</table>';
	}
?>
					
				</td>
			</tr>
<?php
} else {
	if ($ReadOnly == "") {
?>
			<tr>
				<td class="LibelleConnect" colspan="2" align="center">Pour associer des fichiers à cette procédure, vous devez préalablement l'enregistrer.</td>
			</tr>

<?php
	}
}
?>
		</table>
		<br>
<?
if ($id_procedure) { include 'partials/forms/afficher_cacher_button.php'; }

if ($ReadOnly == "") { WriteBTNForm(true, $ShortFileName); }
?>
		</form>
<?
		WriteBoxData2End();
?>
			<br>
			<table width="100%" border="0" cellspacing="01" cellpadding="01">
				<tr class="TDDataListTitre">
					<td nowrap width="100%">Titre procédure</td>
<?php
if (!$ReadOnly) {
?>
					<td nowrap>Visible client</td>
<?php
}
?>
					<td nowrap>Fichiers</td>
				</tr>
<?
if ($ReadOnly) $sql_visible = " AND visible_client = '1'";
$query = "SELECT * FROM ".$TblProcedure.$SQL_WhereClient.$sql_visible." ORDER BY titre_procedure";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result)) {
	$visible 		= ($data["visible_client"]) ? "<img src=\"img/ico_checkbox_titre.gif\">" : "&nbsp;";
	$nb_files 		= GetRecordCount($TblProcedure_file, "id_procedure_fk = ".$data["id_procedure"]);
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_procedure'] == $data["id_procedure"]){$Class = "TDDataListOver";}
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_procedure=<?= $data["id_procedure"]; ?>'">
					<td nowrap><?= $data["titre_procedure"]; ?></td>
<?php
if (!$ReadOnly) {
?>
					<td nowrap align="center"><?= $visible; ?></td>
<?php
}
?>
					<td nowrap align="right"><?= $nb_files; ?></td>
				</tr>
<?
}
?>
			</table>

		</td>
	</tr>
</table>
<br>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
function CheckForm()
{
	if (frm.titre_procedure.value == "")
	{
		alert("Merci de saisir le titre de la procédure");
		return false;
	}
}

function description_print() {
	if (!confirm("Cette action va enregistrer la procédure avant de lancer l'impression.\nContinuer ?")) return false;
	frm.submit();
	popup('procedure_print_pop.php?id_procedure=<?php echo $id_procedure; ?>', 'pop_procedure_print', 'yes', 400, 220, 'yes', 1);
	//w = window.open("procedure_print_pop.php","pop_procedure_print","width=400,height=200");
	//w.document.write(frm.description.value);
	//w.print();
	//w.close();
	//w.document.getElementById("div_decription_print").innerText = frm.description.value;
	
	//w.close();
	//Mypopup = popup('procedure_print_pop.php?id_procedure=<?php echo $id_procedure; ?>', 'pop_procedure_print', 'yes', 400, 220, 'yes', 1);
	//Mypopup.div_decription_print.innerText = frm.description.value;
	//Mypopup.pop_procedure_print.div_decription_print.innerText = 'toto';
	/*
	document.getElementById("div_decription_print").innerText = frm.description.value;
	document.body.style.display = "none";
	document.getElementById("div_decription_print").style.display = "block";
	self.print();
	document.body.style.display = "block";
	*/
}
//-->
</SCRIPT>
<script src="js/toggleVisibility.js"></script>
<? include "inc/bas.php"; ?>

