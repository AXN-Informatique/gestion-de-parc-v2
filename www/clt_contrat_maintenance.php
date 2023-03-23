<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

echo $Log_id_client;

$id_cm 		= $_GET["id_cm"];

if ($_POST["submit"] != "")
{
	if ( $id_cm != "")
	// mise à jour
	{
		$query = 	"UPDATE ".$TblCM." SET
					num_cm				= '".$_POST["num_cm"]."',
					intitule			= '".$_POST["intitule"]."',
					date_debut			= '".$_POST["date_debut"]."',
					duree				= '".$_POST["duree"]."',
					date_fin			= '".$_POST["date_fin"]."',
					id_type_fk			= '".$_POST["id_type_fk"]."',
					id_etat_fk			= '".$_POST["id_etat_fk"]."',
					commentaire_contrat	= '".$_POST["commentaire_contrat"]."',
					commentaire_axn		= '".$_POST["commentaire_axn"]."',
					mail				= '".$_POST["mail"]."',
					quantite			= '".$_POST["quantite"]."',
					unite				= '".$_POST["unite"]."',
					prix				= '".$_POST["prix"]."',
					periodicite			= '".$_POST["periodicite"]."',
					paiement			= '".$_POST["paiement"]."',
					excedent_autorise	= '".$_POST["excedent_autorise"]."',
					id_site_cm_fk		= '".$_POST["id_site_cm_fk"]."',
					solde_initial		= '".$_POST["solde_initial"]."',
					mode_envoi			= '".$_POST["mode_envoi"]."',
					telemaintenance		= '".$_POST["telemaintenance"]."'
					WHERE id_cm = ".$id_cm;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblCM." (
					id_client_fk,
					num_cm,
					intitule,
					date_debut,
					duree,
					date_fin,
					id_type_fk,
					id_etat_fk,
					commentaire_contrat,
					commentaire_axn,
					mail,
					quantite,
					unite,
					prix,
					periodicite,
					paiement,
					excedent_autorise,
					id_site_cm_fk,
					solde_initial,
					mode_envoi,
					telemaintenance
					)
					VALUES(
					'".$Log_id_client."',
					'".$_POST["num_cm"]."',
					'".$_POST["intitule"]."',
					'".$_POST["date_debut"]."',
					'".$_POST["duree"]."',
					'".$_POST["date_fin"]."',
					'".$_POST["id_type_fk"]."',
					'".$_POST["id_etat_fk"]."',
					'".$_POST["commentaire_contrat"]."',
					'".$_POST["commentaire_axn"]."',
					'".$_POST["mail"]."',
					'".$_POST["quantite"]."',
					'".$_POST["unite"]."',
					'".$_POST["prix"]."',
					'".$_POST["periodicite"]."',
					'".$_POST["paiement"]."',
					'".$_POST["excedent_autorise"]."',
					'".$_POST["id_site_cm_fk"]."',
					'".$_POST["solde_initial"]."',
					'".$_POST["mode_envoi"]."',
					'".$_POST["telemaintenance"]."'
					)";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_cm = mysql_insert_id();
		
		$RedirectFile = $FileName."id_cm=".$id_cm;
		echo $RedirectFile;
	}
	// /ajout
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "<?=$RedirectFile;?>";
//-->
</SCRIPT>
<?
}

if ( $id_cm != "")
{
	$query = "SELECT * FROM ".$TblCM." WHERE id_cm = ".$id_cm;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_client_fk			= $data["id_client_fk"];
		$num_cm					= $data["num_cm"];
		$intitule				= $data["intitule"];
		$date_debut				= $data["date_debut"];
		$duree					= $data["duree"];
		$date_fin				= $data["date_fin"];
		$id_type_fk				= $data["id_type_fk"];
		$id_etat_fk				= $data["id_etat_fk"];
		$commentaire_contrat	= $data["commentaire_contrat"];
		$commentaire_axn		= $data["commentaire_axn"];
		$mail					= $data["mail"];
		$quantite				= $data["quantite"];
		$unite					= $data["unite"];
		$prix					= $data["prix"];
		$periodicite			= $data["periodicite"];
		$paiement				= $data["paiement"];
		$excedent_autorise		= $data["excedent_autorise"];
		$id_site_cm_fk			= $data["id_site_cm_fk"];
		$solde_initial			= $data["solde_initial"];
		$mode_envoi				= $data["mode_envoi"];
		$telemaintenance		= $data["telemaintenance"];
	}
}

WriteTitrePage("Contrats de maintenance", "");?>

<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
<table border="0" width="95%" cellspacing="0" cellpadding="2" align="center">
<tr>
	<td rowspan="2" height="100%">

<?			WriteBoxData2Begin("", "&nbsp;Identification du contrat", "", "", "", "");?>

			<table width="100%" border="0" cellspacing="0" cellpadding="2">
				<tr>
					<td class="TDFormTitre" nowrap align="right">N° CM</td>
					<td><input type="text" name="num_cm" size="20" value="<?=$num_cm?>"></td>
				</tr>
					<tr>
					<td class="TDFormTitre" nowrap align="right">Intitulé CM</td>
					<td><input type="text" name="intitule" size="20" value="<?=$intitule?>"></td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">Date début</td>
					<td><input type="text" name="date_debut" size="20" value="<?=$date_debut?>"></td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">Durée</td>
					<td class="TDFormData"><input type="duree" name="num_serie" size="1" value="<?=$duree?>"> mois</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">Date fin</td>
					<td><input type="text" name="date_fin" size="20" value="<?=$date_fin?>"></td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">Type de CM</td>
					<td><select name="id_type_fk">
							<option value=""></option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'type_contrat_maintenance' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_type_fk) {$selected = "selected";} else {$selected = "";}
?>
							<option value="<?= $data["id_liste"]?>" <?= $selected?>><?= $data["libelle"]?></option>
<?
}
?>
						</select>
					</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">État</td>
					<td><select name="id_etat_fk">
							<option value=""></option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'etat_contrat_maintenance' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_etat_fk) {$selected = "selected";} else {$selected = "";}
?>
							<option value="<?= $data["id_liste"]?>" <?= $selected?>><?= $data["libelle"]?></option>
<?
}
?>
						</select>
					</td>
				</tr><tr>
					<td class="TDFormTitre" align="right">Commentaire contrat</td>
					<td><input type="text" name="commentaire_contrat" size="20" value="<?=$commentaire_contrat?>"></td>
				</tr><tr>
					<td class="TDFormTitre" align="right">Commentaire AXN</td>
					<td><input type="text" name="commentaire_axn" size="20" value="<?=$commentaire_axn?>"></td>
				</tr><tr>
					<td class="TDFormTitre" align="right">Email envoi contrat</td>
					<td><input type="text" name="mail" size="20" value="<?=$mail?>"></td>
				</tr>
			</table>

<?			WriteBoxData2End();?>

	</td><td height="100%">

<?			WriteBoxData2Begin("", "&nbsp;Élements de facturation", "", "", "", "");?>

			<table width="100%" border="0" cellspacing="0" cellpadding="2">
				<tr>
					<td class="TDFormTitre" nowrap align="right">Qté vendue</td>
					<td><input type="text" name="quantite" size="5" value="<?=$quantite?>">
						<select name="quick_nom_poste">
							<option value="">Heure</option>
						</select>
					</td>
				</tr>
					<tr>
					<td class="TDFormTitre" nowrap align="right">Prix unitaire</td>
					<td class="TDFormData nowrap"><input type="text" name="unite" size="10" value="<?=$unite?>"> € HT</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">Périodicité</td>
					<td><select name="periodicite">
							<option value=""></option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'periode_contrat_maintenance' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $periodicite) {$selected = "selected";} else {$selected = "";}
?>
							<option value="<?= $data["id_liste"]?>" <?= $selected?>><?= $data["libelle"]?></option>
<?
}
?>
						</select>
					</td>
				</tr><tr>
					<td class="TDFormTitre" align="right">Mode de paiment</td>
					<td><select name="paiement">
							<option value=""></option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'type_facturation' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $paiement) {$selected = "selected";} else {$selected = "";}
?>
							<option value="<?= $data["id_liste"]?>" <?= $selected?>><?= $data["libelle"]?></option>
<?
}
?>
						</select>
					</td>
				</tr><tr>
					<td class="TDFormTitre" align="right">Excédent autorisé</td>
					<td class="TDFormData" nowrap><input type="text" name="excedent_autorise" size="5" value="<?=$excedent_autorise?>"> Même unité que Qté vendue</td>
				</tr>
			</table>

<?			WriteBoxData2End();?>

	</td>
</tr><tr>
	<td height="100%">
	
<?			WriteBoxData2Begin("", "&nbsp;Frais de déplacements", "", "", "", "");?>

			<table width="100%" border="0" cellspacing="0" cellpadding="2">
				<tr>
					<td class="TDFormTitre" align="center">Site</td>
					<td class="TDFormTitre" align="left" width="100%">&nbsp;&nbsp;Heure</td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">&nbsp;Site AAAA&nbsp;</td>
					<td><input type="text" name="num_serie" size="5"></td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">&nbsp;Site BBBB&nbsp;</td>
					<td><input type="text" name="num_serie" size="5"></td>
				</tr><tr>
					<td class="TDFormTitre" nowrap align="right">&nbsp;Site CCCC&nbsp;</td>
					<td><input type="text" name="num_serie" size="5"></td>
				</tr>
			</table>

<?			WriteBoxData2End();?>

	</td>
</tr><tr>
	<td colspan="2">

<?			WriteBoxData3Begin();?>

					<table width="100%" border="0" cellspacing="0" cellpadding="2">
						<tr>
							<td class="TDFormTitre" nowrap align="right">Solde initial</td>
							<td><input type="text" name="solde_initial" size="20" value="<?=$solde_initial?>"></td>
						</tr><tr>
							<td class="TDFormTitre" nowrap align="right">Télémaintenance</td>
							<td><input type="checkbox" name="telemaintenance" value="1" <? if ($telemaintenance == 1) { ?> checked<? } ?>></td>
						</tr><tr>
							<td class="TDFormTitre" align="right">Mode d'envoi du suivi</td>
							<td>
								<select name="mode_envoi">
									<option value="">Lien mail</option>
								</select>
							</td>
						</tr>
<?
if ($ReadOnly == "") {
?>
						<tr>
							<td colspan="2"><?WriteBTNForm(true, $ShortFileName);?></td>
						</tr>
<?
}
?>
					</table>

<?			WriteBoxData3End();?>

	</td>
</tr><tr>
	<td colspan="2">
	
<?			WriteBoxData2Begin("Intervention", "&nbsp;Liste des contrat de maintenance", "", "", "", ""); ?>

			<table width="100%" border="0" cellspacing="01" cellpadding="01" id="Intervention">
				<tr class="TDDataListTitre">
					<td>CM</td>
					<td>Type</td>
					<td>Mode fact.</td>
					<td>Périodicité</td>
					<td>Début</td>
					<td>Fin</td>
					<td>Qté mensuel</td>
					<td>État</td>
				</tr>
<?
$query =   "SELECT id_cm, num_cm, TblType.libelle AS type, TblPaiement.libelle AS paiement, TblPeriode.libelle AS periodicite, TblEtat.libelle AS etat, date_debut, date_fin, quantite
			FROM ".$TblCM."
			LEFT JOIN ".$TblListe." TblType
			ON TblType.id_liste = id_type_fk
			LEFT JOIN ".$TblListe." TblPaiement
			ON TblPaiement.id_liste = paiement
			LEFT JOIN ".$TblListe." TblPeriode
			ON TblPeriode.id_liste = periodicite
			LEFT JOIN ".$TblListe." TblEtat
			ON TblEtat.id_liste = id_etat_fk
			".$SQL_WhereClient."
			ORDER BY num_cm";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_cm'] == $data["id_cm"]){$Class = "TDDataListOver";}
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_cm=<?= $data["id_cm"]; ?>'">
					<td nowrap><?= $data["num_cm"] ?></td>
					<td nowrap><?= $data["type"] ?></td>
					<td nowrap><?= $data["paiement"] ?></td>
					<td nowrap><?= $data["periodicite"] ?></td>
					<td nowrap><?= $data["date_debut"] ?></td>
					<td nowrap><?= $data["date_fin"] ?></td>
					<td nowrap><?= $data["quantite"] ?></td>
					<td nowrap><?= $data["etat"] ?></td>
				</tr>
<?
}
?>
			</table>
			
<?			WriteBoxData2End(); ?>

	</td>
</tr>
</table>
</form>

<?
include "inc/bas.php";
?>