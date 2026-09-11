<?
// Activation / désactivation
if (isset($_GET["actif"]) && isset($_GET["id_client"])){
	mysql_query("UPDATE `".$TblClient."` SET `actif` = '".$_GET["actif"]."' WHERE `t01_client`.`id_client` = ".$_GET["id_client"]);
}
// Activation / désactivation

/*********************************************************** Liste des clients *********************************************************************/
if ($Id_Intervenant != ""){$Prenom_Intervenant = "(".GetUnicData($TblIntervenant, "id_intervenant = ".$Id_Intervenant, "prenom").")";}
WriteBoxData2Begin("", "<img src=\"img/ico_fiche_client.gif\" align=\"absmiddle\" vspace=\"2\" hspace=\"2\">&nbsp;Session Administrateur ".$Prenom_Intervenant." - Connecté pour le client : <span style=\"color:#36A828;\">".$Log_client."</span>", "", "", "", "");
WriteBoxData2End();
?>
<br>
<!-- 										Formulaire  de 																			
												Recherche											  							 -->
			<table border="0" width="100%" cellspacing="0" cellpadding="2" align="center">
				<tr>
					<td>
						<form name="frm" id="frm" action="" method="get">
<?						WriteBoxData2Begin("Recherche", "&nbsp;Recherche", "", "", "", ""); ?>
						<table width="100%" border="0" cellspacing="01" cellpadding="01" id="Recherche">
							<tr class="TDDataListTitre">
								<td>Client</td>
								<td><input name="recherche_client" id="recherche_client" value="<?php echo $_GET["recherche_client"];?>" size="50"></td>
								<td>Etat</td>
								<td>
									<input type="hidden" name="liste" value="oui">
									<select name="filtre">
										<option value="1" <?php echo !isset($_GET["filtre"]) || $_GET["filtre"]=="1" ? "selected": "";?>>Client actif</option>
										<option value="0" <?php echo $_GET["filtre"]=="0" ? "selected": "";?>>Client non-actif</option>
										<option value="2" <?php echo $_GET["filtre"]=="2" ? "selected": "";?>>Client actif/non-actif</option>
									</select>
								</td>
								<td><input type="Submit" value="Rechercher" class="BTNValidOff"></td>
							</tr>
						</table>
<?						WriteBoxData2End(); 												?>
						</form>
					</td>
				</tr>
			</table>
<!-- 										Formulaire  de 																			
												Recherche											  							 -->
<?
switch ($_GET["filtre"]){
	case "0" :
		$filtre = "AND actif='0'";
		break;
	case "2" :
		$filtre = "";
		break;
	default :
		$filtre = "AND actif='1'";
		break;
}
$filtre .= ($_GET["recherche_client"]) ? " AND raison_sociale LIKE '%".mysql_real_escape_string($_GET["recherche_client"])."%'" : "";
$NB_Clients = GetRecordCount($TblClient, "1=1 ".$filtre);
WriteBoxData2Begin("TR_Clients", "&nbsp;Liste des clients (".$NB_Clients.")", "", "ico_new.gif", "Nouveau client", "self.location.href='clt.php'");
?>
<table width="100%" border="0" cellspacing="01" cellpadding="01" id="TR_Clients">
	<tr class="TDDataListTitre">
		<td nowrap align="center">Connexion</td>
		<td nowrap>Client</td>
		<td nowrap>Ville</td>
		<td nowrap>Tél.</td>
		<td nowrap align="center"><img src="img/ico_tache.gif" align="absmiddle" alt="Nombre de tâches"></td>
		<td nowrap align="center"><img src="img/ico_tache_poste.gif" align="absmiddle" alt="Nombre de postes"></td>
		<td nowrap align="center"><img src="img/ico_tache_imprimante.gif" align="absmiddle" alt="Nombre d'imprimantes"></td>
		<td nowrap align="center"><img src="img/ico_tache_element_reseau.gif" align="absmiddle" alt="Nombre d'éléments réseau"></td>
		<td nowrap>actif</td>
		<td nowrap>GP à jour	</td>
	</tr>
<?
$query = "SELECT * FROM ".$TblClient." WHERE 1=1 ".$filtre." ORDER BY raison_sociale";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
    $NB_Taches      = GetRecordCount($TblDemandeInter, " ((id_etat_fk NOT IN (".id_etat_termine.",".id_etat_abandon.",".id_annule_interne.") OR id_etat_fk IS NULL) AND id_client_fk=".$data["id_client"].")");
    $NB_Postes 		= GetRecordCount($TblPoste, "id_client_fk = ".$data["id_client"]);
	$NB_Imprimantes = GetRecordCount($TblCLTImprim, "id_client_fk = ".$data["id_client"]);
	$NB_Elements 	= GetRecordCount($TblElementReseau, "id_client_fk = ".$data["id_client"]);
	
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($data["id_client"] == ID_CLIENT_HORS_CM) $Class = 'TDDataListOver';
?>
		<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'">
			<td nowrap align="center"><a href="index.php?connect_client=<?=$data["id_client"]?>" title="Se connecter en tant que">Connexion</a></td>
			<td nowrap><a href="clt.php?id_client=<?= $data["id_client"]; ?>" class="modifications" title="Fiche client"><?= $data["raison_sociale"]; ?></a></td>
			<td nowrap><?= $data["ville"]; ?></td>
			<td nowrap><?= $data["tel"]; ?></td>
			<td nowrap align="right"><?= $NB_Taches; ?></td>
			<td nowrap align="right"><?= $NB_Postes; ?></td>
			<td nowrap align="right"><?= $NB_Imprimantes; ?></td>
			<td nowrap align="right"><?= $NB_Elements; ?></td>
			<td nowrap align="center"><a href="?actif=<?echo !$data["actif"] ? 1 : 0;?>&id_client=<?= $data["id_client"];?><?php echo isset($_GET["filtre"]) ? "&filtre=".$_GET["filtre"] : "" ;?>"><img border="0" src="img/<?= $data["actif"]; ?>.gif"></a></td>
			<td nowrap align="center"><img border="0" src="img/<? echo ($data["id_tech_validation"] != null && $data["date_validation"] != null) ? 1 : 0 ; ?>.gif"></a></td>
		</tr>
<?
}
?>
</table>
<table width="100%" _align="right" border="0" cellspacing="0" cellpadding="02">
	<tr>
		<td class="LibelleConnect">Cliquez sur Nouveau pour créer un client</td>
		<td align="right"><input type="button" name="new" value="Nouveau" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='clt.php'"></td>
	</tr>
</table>
<?
WriteBoxData2End();
?>

<script>
if (document.getElementById('recherche_client')) {
	document.getElementById('recherche_client').focus();
}
</script>