<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Logiciels client", "img_titre_logiciel.gif");

$id_client_logiciel = $_GET["id_client_logiciel"];

// validation du formulaire
if ($_POST["id_logiciel_fk"] != "")
{
	if ($_POST["id_type_licence_fk"] == "") { $id_type_licence_fk 	= "NULL"; } else { $id_type_licence_fk 	= $_POST["id_type_licence_fk"]; 			}
	if ($_POST["nb_licence_poste"] 	 == "") { $nb_licence_poste 	= "NULL"; } else { $nb_licence_poste 	= $_POST["nb_licence_poste"]; 	 			}
	if ($_POST["date_achat"] 		 == "") { $date_achat 			= "NULL"; } else { $date_achat 		 	= "'".dateFRtoUS($_POST["date_achat"])."'";	}

    $commentaire = encrypt(stripslashes($_POST["commentaires"]));

	// mise à jour
	if ( $id_client_logiciel != "")
	{
		$query = 	"UPDATE ".$TblCLTLogiciel." 
			SET 
				id_logiciel_fk = ".$_POST["id_logiciel_fk"]."
				, num_serie = '".$_POST["num_serie"]."'
				, date_achat = ".$date_achat."
				, id_type_licence_fk = ".$id_type_licence_fk."
				, nb_licence_poste = ".$nb_licence_poste."
				, commentaires = '".$commentaire."'
				, t01_08_actif = '".$_POST["t01_08_actif"]."' 
			WHERE id_client_logiciel = ".$id_client_logiciel;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

		$RedirectFile = $FileName;
	}
	// /mise à jour

	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblCLTLogiciel." (id_client_fk, id_logiciel_fk, num_serie, date_achat, id_type_licence_fk, nb_licence_poste, commentaires)
					 VALUES(".$Log_id_client.", ".$_POST["id_logiciel_fk"].", '".$_POST["num_serie"]."', ".$date_achat."".
					 ", ".$id_type_licence_fk.", ".$nb_licence_poste.", '".$commentaire."')";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

		$id_client_logiciel = mysql_insert_id();

		$RedirectFile = $FileName."id_client_logiciel=".$id_client_logiciel;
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

if ( $id_client_logiciel != "")
{
	$query = "SELECT * FROM ".$TblCLTLogiciel." WHERE id_client_logiciel = ".$id_client_logiciel;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_client_logiciel = $data["id_client_logiciel"];
		$id_logiciel_fk 	= $data["id_logiciel_fk"];
		$num_serie 			= $data["num_serie"];
		$date_achat 		= $data["date_achat"];
		$id_type_licence_fk = $data["id_type_licence_fk"];
		$nb_licence_poste 	= $data["nb_licence_poste"];
		$commentaires 	    = $data["commentaires"] ? decrypt($data["commentaires"]) : '';
		$t01_08_actif	 	= $data["t01_08_actif"];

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
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un logiciel client", "", "ico_new.gif", "Nouveau logiciel client", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Logiciel</td>
				<td class="TDFormData">
					<select name="id_logiciel_fk" class="<?=$ClassForm;?>" <?=$Disabled;?>>
<?
$query = "SELECT id_logiciel, nom_logiciel, libelle FROM ".$TblLogiciel." LEFT JOIN ".$TblListe." ON id_liste = id_editeur_fk WHERE t08_actif = '1' ORDER BY libelle, nom_logiciel";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_logiciel"] == $id_logiciel_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_logiciel"]; ?>"<?=$Selected;?>><?= $data["libelle"]." - ".$data["nom_logiciel"]; ?></option>
<?
}
?>
					</select><?=WriteIcoPopAddToCommon("logiciel_pop.php", 500, 340);?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">N° série</td>
				<td class="TDFormData"><input type="text" name="num_serie" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="53" value="<?=$num_serie;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Date achat</td>
				<td class="TDFormData"><input type="text" name="date_achat" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="10" value="<?=dateUStoFR($date_achat);?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Type licence</td>
				<td class="TDFormData">
					<select name="id_type_licence_fk" class="<?=$ClassForm;?>" <?=$Disabled;?>>
						<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'type_licence' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_type_licence_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("type_licence", "frm.id_type_licence_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre">Licence</td>
				<td class="TDFormData"><input type="text" name="nb_licence_poste" class="<?=$ClassForm;?>" <?=$ReadOnly;?> size="3" value="<?=$nb_licence_poste;?>"> postes</td>
			</tr>

            <?php if ($LogProfil == "ADM"){ ?>
                <tr>
                    <td class="TDFormTitre">Commentaires AXN <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
                    <td class="TDFormData" nowrap>
                        <textarea cols="60" rows="8" id="commentaires" name="commentaires" data-hide <?=$ReadOnly;?> class="<?=$ClassForm;?>"><?=$commentaires;?></textarea>
                    </td>
                </tr>
            <?php } ?>

			<tr>
				<td class="TDFormTitre" valign="top">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="t01_08_actif" value="1"<? if($t01_08_actif == "1") { ?> checked<? } ?> <?=$Disabled;?> ></td>
			</tr>
<?
	if(isset($id_client_logiciel)){
?>
			<tr>
				<td colspan="2"><br>
<?
		$NBPostesActifs	= GetRecordCount($TblPosteLogiciel." INNER JOIN t03_poste ON id_poste_fk = id_poste", "poste_actif = '1' AND id_client_logiciel_fk = ".$id_client_logiciel);
		if ($NBPostesActifs > 1) { $LibPoste = " postes"; } else { $LibPoste = " poste"; }

        WriteBoxData2Begin("", "&nbsp;Liste des postes actifs avec ce logiciel (".$NBPostesActifs.$LibPoste.")", "", "", "", "");
?>
		<table width="100%" border="0" cellspacing="01" cellpadding="0">
			<tr class="TDDataListTitre">
               <td nowrap>Code poste</td>
               <td nowrap>Service</td>
            </tr>
<?
		$query = "SELECT id_poste, nom_poste, nom_service FROM ".$TblPosteLogiciel."
		LEFT JOIN t03_poste ON id_poste_fk = id_poste
		LEFT JOIN t12_service ON id_service_fk = id_service
		WHERE t03_poste.poste_actif = '1'
		AND id_client_logiciel_fk = ".$id_client_logiciel;
		$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		while ($data = mysql_fetch_assoc($result)){
?>
			<tr class="TDDataList1">
				<td nowrap><a target="_blanck" href="/clt_poste_frm.php?id_poste=<?php echo $data['id_poste']; ?>"><?= $data['nom_poste']; ?></a></td>
				<td nowrap><?= $data['nom_service']; ?></td>
			</tr>
<?
		}
?>
		</table>
<?
        WriteBoxData2End();
?>
			<br>
		</td>
			</tr>
<?
	}
?>

<?php // liste des postes inactifs ?>
<?
	if(isset($id_client_logiciel)){
?>
			<tr>
				<td colspan="2"><br>
<?
		$NBPostesInactifs	= GetRecordCount($TblPosteLogiciel." INNER JOIN t03_poste ON id_poste_fk = id_poste", "poste_actif = '0' AND id_client_logiciel_fk = ".$id_client_logiciel);
		if ($NBPostesInactifs > 1) { $LibPoste = " postes"; } else { $LibPoste = " poste"; }

        WriteBoxData2Begin("", "&nbsp;Liste des postes inactifs avec ce logiciel (".$NBPostesInactifs.$LibPoste.")", "", "", "", "");
?>
		<table width="100%" border="0" cellspacing="01" cellpadding="0">
			<tr class="TDDataListTitre">
               <td nowrap>Code poste</td>
               <td nowrap>Service</td>
            </tr>
<?
		$query = "SELECT id_poste, nom_poste, nom_service FROM ".$TblPosteLogiciel."
		LEFT JOIN t03_poste ON id_poste_fk = id_poste
		LEFT JOIN t12_service ON id_service_fk = id_service
		WHERE t03_poste.poste_actif = '0'
		AND id_client_logiciel_fk = ".$id_client_logiciel;
		$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		while ($data = mysql_fetch_assoc($result)){
?>
			<tr class="TDDataList1">
				<td nowrap><a target="_blanck" href="/clt_poste_frm.php?id_poste=<?php echo $data['id_poste']; ?>"><?= $data['nom_poste']; ?></a></td>
				<td nowrap><?= $data['nom_service']; ?></td>
			</tr>
<?
		}
?>
		</table>
<?
        WriteBoxData2End();
?>
			<br>
		</td>
			</tr>
<?
	}
?>
	</table>
    <? if ($id_client_logiciel) { include 'partials/forms/afficher_cacher_button.php'; } ?>

<?
if ($ReadOnly == "") {
?>
		<div align="center">
			<input type="submit" name="submit" value="Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
			<input type="reset" name="reset" value="Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
			<input type="button" name="new" value="Nouveau" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='<?=$ShortFileName;?>'">
			<input type="button" name="modif" value="    Supprimer" class="BTNDeleteOff" onMouseOver="this.className='BTNDeleteOver';" onMouseOut="this.className='BTNDeleteOff';" onclick="popup('clt_modif_logiciel_pop.php?id_client_logiciel=<?=$id_client_logiciel;?>&t01_08_actif=<?=$t01_08_actif;?>', 'pop_modif_logiciel', 'yes', 450, 400, 'yes', 1)">
		</div>
<?
}
?>
		</form>
<?
		WriteBoxData2End();
?>
		<br>
<?
		WriteBoxData2Begin("", "&nbsp;Liste des logiciels client", "", "", "", "");
?>

			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Editeur</td>
					<td nowrap>Logiciel</td>
					<td nowrap>N° de  série</td>
					<td nowrap>Type de licence</td>
					<td nowrap title="Nombre de postes pour la licence">Nb postes autorisés</td>
					<td nowrap align="center" colspan="2">Installé sur</td>
					<td nowrap align="center">Actif</td>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
$query = "SELECT DISTINCT id_client_logiciel, nom_logiciel, date_achat, liste.libelle AS 'libelle',nb_licence_poste, t01_08_actif, num_serie, editeur.libelle AS 'editeur'
FROM ".$TblCLTLogiciel. "
LEFT JOIN ".$TblLogiciel." ON id_logiciel_fk = id_logiciel
LEFT JOIN ".$TblListe." liste ON liste.id_liste = id_type_licence_fk
LEFT JOIN ".$TblListe." editeur ON editeur.id_liste = id_editeur_fk
WHERE id_client_fk = ".$Log_id_client."
ORDER BY nom_logiciel";

$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	//if ($_GET['id_client_logiciel'] == $data["id_client_logiciel"]){$Class = "TDDataListOver";}
	if (is_null($data["t01_08_actif"]) || $data["t01_08_actif"] == 0) { $ImgActif = "&nbsp;";}
	else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }

	$NBPostesActifs	= GetRecordCount($TblPosteLogiciel." INNER JOIN t03_poste ON id_poste_fk = id_poste", "poste_actif = '1' AND id_client_logiciel_fk = ".$data["id_client_logiciel"]);
	if ($NBPostesActifs > 1) { $LibPosteActif = " actifs"; } else { $LibPosteActif = " actif&nbsp;"; }
	$NBPostesInactifs	= GetRecordCount($TblPosteLogiciel." INNER JOIN t03_poste ON id_poste_fk = id_poste", "poste_actif = '0' AND id_client_logiciel_fk = ".$data["id_client_logiciel"]);
	if ($NBPostesInactifs > 1) { $LibPosteInactif = " inactifs"; } else { $LibPosteInactif = " inactif&nbsp;"; }
/*	$NBPostes	= GetRecordCount($TblPosteLogiciel, " id_client_logiciel_fk = ".$data["id_client_logiciel"]);
	if ($NBPostes > 1) { $LibPoste = " postes"; } else { $LibPoste = " poste"; }*/
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_client_logiciel=<?= $data["id_client_logiciel"]; ?>'">
					<td nowrap><?= $data["editeur"]; ?></td>
					<td nowrap><?= $data["nom_logiciel"]; ?></td>
					<td nowrap><?= $data["num_serie"]; ?></td>
					<td nowrap><?= $data["libelle"]; ?></td>
					<td nowrap><?= $data["nb_licence_poste"]; ?></td>
					<td nowrap align="right"><?= $NBPostesActifs.$LibPosteActif; ?></td>
					<td nowrap align="right"><?= $NBPostesInactifs.$LibPosteInactif; ?></td>
					<td nowrap align="center"><?= $ImgActif; ?></td>
					<!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_client_logiciel=<?= $data["id_client_logiciel"]; ?>'"></td> -->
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
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
function CheckForm()
{
	if (CheckDate(frm.date_achat, "date d'achat", false) == false) { return false; }
	/*
	if (frm.nom_logiciel.value == "")
	{
		alert("Merci de saisir le nom du logiciel");
		return false;
	}
	*/
}
//-->
</SCRIPT>

<script src="js/toggleVisibility.js"></script>

<? include "inc/bas.php"; ?>

