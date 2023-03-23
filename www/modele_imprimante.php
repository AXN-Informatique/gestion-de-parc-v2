<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Modèles d'imprimantes", "img_titre_modele_imprimante.gif");

$id_imprimante_modele = $_GET["id_imprimante_modele"];

// validation du formulaire
if ($_POST["id_marque_imprimante_fk"] != "")
{
	if ($_POST["id_marque_imprimante_fk"] == "") { $id_marque_imprimante_fk = "NULL"; } else { $id_marque_imprimante_fk = $_POST["id_marque_imprimante_fk"]; }
	if ($_POST["id_technologie_imprimante_fk"] == "") { $id_technologie_imprimante_fk = "NULL"; } else { $id_technologie_imprimante_fk = $_POST["id_technologie_imprimante_fk"]; }
	if ($_POST["couleur"] == "") { $couleur = "0"; } else { $couleur = "1"; }
	// mise à jour
	if ( $id_imprimante_modele != "")
	{
		$query = 	"UPDATE ".$TblImprimModel." SET id_marque_imprimante_fk = ".$id_marque_imprimante_fk.", id_technologie_imprimante_fk = ".$id_technologie_imprimante_fk.", ". 
					" modele_imprimante = '".$_POST["modele_imprimante"]."', couleur = '".$couleur."', t11_actif = '".$_POST["t11_actif"]."'". 
					" WHERE id_imprimante_modele = ".$id_imprimante_modele;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblImprimModel." (id_marque_imprimante_fk, id_technologie_imprimante_fk, modele_imprimante, couleur)
					 VALUES(".$id_marque_imprimante_fk.", ".$id_technologie_imprimante_fk.", '".$_POST["modele_imprimante"]."', '".$couleur."')";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_imprimante_modele = mysql_insert_id();
		
		$RedirectFile = $FileName."id_imprimante_modele=".$id_imprimante_modele;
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

if ( $id_imprimante_modele != "")
{
	$query = "SELECT * FROM ".$TblImprimModel." WHERE id_imprimante_modele = ".$id_imprimante_modele;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_imprimante_modele 			= $data["id_imprimante_modele"];
		$id_marque_imprimante_fk		= $data["id_marque_imprimante_fk"];
		$id_technologie_imprimante_fk 	= $data["id_technologie_imprimante_fk"];
		$modele_imprimante 				= $data["modele_imprimante"];
		$couleur 						= $data["couleur"];
		$t11_actif						= $data["t11_actif"];
		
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
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un modèle d'imprimante", "", "ico_new.gif", "Nouveau modèle d'imprimante", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="50%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Marque</td>
				<td class="TDFormData">
					<select name="id_marque_imprimante_fk">
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'marque' AND t00_actif = '1' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_marque_imprimante_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("marque", "frm.id_marque_imprimante_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">Modèle</td>
				<td class="TDFormData"><input type="text" name="modele_imprimante" value="<?=$modele_imprimante;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Technologie</td>
				<td class="TDFormData">
					<select name="id_technologie_imprimante_fk">
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'technologie_imprimante' AND t00_actif = '1' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_technologie_imprimante_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("technologie_imprimante", "frm.id_technologie_imprimante_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">Couleur</td>
				<td class="TDFormData"><input type="checkbox" name="couleur" value="1"<? if($couleur == "1") { ?> checked<? } ?>></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="t11_actif" value="1"<? if($t11_actif == "1") { ?> checked<? } ?>></td>
			</tr>
		</table>
		<div align="center">
			<input type="submit" name="submit" value="  Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
			<input type="reset" name="reset" value="   Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
			<input type="button" name="new" value="   Nouveau" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='<?=$ShortFileName;?>'">
			<input type="button" name="modif" value="     Remplacer" class="BTNModifOff" onMouseOver="this.className='BTNModifOver';" onMouseOut="this.className='BTNModifOff';" onclick="popup('modif_imprimante_pop.php?id_imprimante_modele=<?=$id_imprimante_modele;?>&t11_actif=<?=$t11_actif;?>', 'modif_imprimante_pop', 'yes', 450, 400, 'yes', 1)">
		</div>
		</form>
<?
		WriteBoxData2End();
?>
			<br>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Marque</td>
					<td nowrap>Modèle</td>
					<td nowrap>Technologie</td>
					<td nowrap align="center">Couleur</td>
					<td nowrap align="center">Actif</td>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
$query =// "SELECT * FROM ".$TblImprimModel." ORDER BY id_marque_imprimante_fk, modele_imprimante";
"SELECT DISTINCT id_imprimante_modele, TblMarque.libelle AS marque, modele_imprimante, TblTechno.libelle AS techno, couleur, t11_actif
FROM ".$TblImprimModel."
LEFT JOIN ".$TblListe." TblMarque
ON TblMarque.id_liste = id_marque_imprimante_fk
LEFT JOIN ".$TblListe." TblTechno
ON TblTechno.id_liste = id_technologie_imprimante_fk
ORDER BY TblMarque.libelle , TblTechno.libelle, modele_imprimante";

$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	//if (!is_null($data["id_marque_imprimante_fk"])) 	 { $Marque = GetUnicData($TblListe, "id_liste = ".$data["id_marque_imprimante_fk"], "libelle"); 	} else { $Marque = ""; }
	//if (!is_null($data["id_technologie_imprimante_fk"])) { $Techno = GetUnicData($TblListe, "id_liste = ".$data["id_technologie_imprimante_fk"], "libelle");} else { $Techno = ""; }
	if (is_null($data["couleur"]) || $data["couleur"] == 0) { $ImgCouleur = "&nbsp;"; }
	else { $ImgCouleur = "<img src=\"img/ico_checkbox_titre.gif\">"; }
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_imprimante_modele'] == $data["id_imprimante_modele"]){$Class = "TDDataListOver";}
	if (is_null($data["t11_actif"]) || $data["t11_actif"] == 0) { $ImgActif = "&nbsp;"; }
	else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_imprimante_modele=<?= $data["id_imprimante_modele"]; ?>'">
					<td nowrap><?= $data["marque"]; ?></td>
					<td nowrap><?= $data["modele_imprimante"]; ?></td>
					<td nowrap><?= $data["techno"]; ?></td>
					<td nowrap align="center"><?= $ImgCouleur; ?></td>
					<td nowrap align="center"><?= $ImgActif; ?></td>
					<!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_imprimante_modele=<?= $data["id_imprimante_modele"]; ?>'"></td> -->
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
	if (frm.id_marque_imprimante_fk.value == "")
	{
		alert("Merci de choisir la marque de l'imprimante");
		return false;
	}
}
//-->
</SCRIPT>

<? include "inc/bas.php"; ?>

