<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_poste = $_GET["id_poste"];

$NomPoste 	= GetUnicData($TblPoste, "id_poste = ".$id_poste, "nom_poste");
WriteTitrePage("Utilisateurs du poste : ".$NomPoste, "img_titre_utilisateur.gif");

// validation du formulaire
if ($_POST["submit"] != "")
{
$query = "SELECT * FROM ".$TblUser.$SQL_WhereClient." ORDER BY nom";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($_POST[$data["id_utilisateur"]] != "")
	{
		//echo "<br>".$data["id_utilisateur"]." reçu";
		if (GetRecordCount($TblPosteUser, "id_poste_fk = ".$id_poste." AND id_utilisateur_fk = ".$data["id_utilisateur"]) == 0)
		{
			$query = 	"INSERT INTO ".$TblPosteUser." (id_poste_fk, id_utilisateur_fk)
						 VALUES(".$id_poste.", ".$data["id_utilisateur"].")";
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
	}
	else
	{
		//echo "<br>".$data["id_utilisateur"]." non reçu";
		$query = 	"DELETE FROM ".$TblPosteUser." WHERE id_poste_fk = ".$id_poste." AND id_utilisateur_fk = ".$data["id_utilisateur"];
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	}



}

// fiche complété
    $id_poste_modele_fk = GetUnicData($TblPoste, "id_poste = ".$id_poste, "id_poste_modele_fk");

    if ($id_poste_modele_fk) {
        $query = "SELECT * FROM type_poste_avec_ecran WHERE id_type_poste_fk = (SELECT id_type_poste_fk FROM ".$TblPosteModel . " WHERE id_poste_modele = " . $id_poste_modele_fk . ")";
        $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        $typePosteAvecEcran = mysql_fetch_array($result);
    } else {
        $typePosteAvecEcran = null;
    }

    $query = "SELECT * FROM t03_poste WHERE id_poste =" . $id_poste;
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    $poste = mysql_fetch_array($result);

    $query = "SELECT * FROM ".$TblUser." INNER JOIN ".$TblPosteUser." ON id_utilisateur_fk = id_utilisateur AND id_poste_fk = ".$id_poste." ORDER BY nom";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    $utilisateursDuPoste = mysql_fetch_array($result);

    $query = "SELECT * FROM ".$TblEcran." INNER JOIN ".$TblPosteEcran." ON id_ecran_fk = id_ecran AND id_poste_fk = ".$id_poste." LEFT JOIN ".$TblListe." ON id_liste = id_marque_ecran_fk ORDER BY libelle, modele_ecran";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    $ecrans = mysql_fetch_array($result);

    $query = "SELECT libelle, nom_logiciel, id_type_licence_fk, nb_licence_poste, id_client_logiciel, date_achat, num_serie FROM ".$TblCLTLogiciel." RIGHT JOIN ".$TblPosteLogiciel." ON id_client_logiciel_fk = id_client_logiciel AND id_poste_fk = ".$id_poste." LEFT JOIN ".$TblLogiciel." ON id_logiciel = id_logiciel_fk LEFT JOIN ".$TblListe." ON id_liste = id_editeur_fk ".$SQL_WhereClient." ORDER BY libelle";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    $logicielsInstalles = mysql_fetch_array($result);

    $query = "SELECT * FROM ".$TblPosteProto." WHERE id_poste_fk = ".$id_poste." ORDER BY nom_ordinateur";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    $protocolesReseau = mysql_fetch_array($result);

    if ($poste["nom_poste"] &&
        $poste["id_poste_modele_fk"] &&
        $poste["id_site_fk"] &&
        $poste["id_service_fk"] &&
        $poste["num_serie"] &&
        $poste["date_achat"] &&
        $poste["duree_garantie"] &&
        $poste["id_processeur_fk"] &&
        $poste["taille_disque_dur"] &&
        $poste["taille_memoire"] &&
        $poste["id_type_memoire_fk"] &&
        $poste["id_os_fk"] &&
        $utilisateursDuPoste &&
        (($typePosteAvecEcran && $ecrans) || !$typePosteAvecEcran) &&
        $logicielsInstalles &&
        ($protocolesReseau && ($protocolesReseau['nom_ordinateur'] && $protocolesReseau['domaine'] && ($protocolesReseau['dhcp'] != 0 || $protocolesReseau['adresse_ip'] !='...')))
    ) {
        $ficheComplete = 1;
    } else {
        $ficheComplete = 0;
    }

    $query = 	"UPDATE t03_poste SET fiche_complete = ".$ficheComplete." WHERE id_poste = ".$id_poste;
    mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
parent.opener.location.reload();
<!--
//window.opener.location.href = window.opener.location.href;
window.opener.frm.submit.click();
self.close();
//-->
</SCRIPT>
<?
// validation du formulaire
}

?>

<form action="<?= $FileName ?>" method="post" name="frm">
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
		WriteBoxData2Begin("", "&nbsp;Liste des utilisateurs du poste", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Nom</td>
					<td nowrap>Prénom</td>
					<td nowrap>Login</td>
					<td nowrap>Password</td>
					<td nowrap align="center"><img src="img/ico_checkbox_titre.gif" alt="" border="0"></td>
				</tr>
<?
$query = "SELECT distinct id_utilisateur FROM ".$TblUser." LEFT JOIN t03_02_poste_utilisateur ON id_utilisateur_fk = id_utilisateur ".$SQL_WhereClient." and (t02_actif = '1' OR id_poste_fk = ".$_GET["id_poste"].") ORDER BY nom";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if (GetRecordCount($TblPosteUser, "id_poste_fk = ".$id_poste." AND id_utilisateur_fk = ".$data["id_utilisateur"]) > 0) { $Checked = " checked"; }
	else { $Checked = ""; }
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'">
					<td nowrap><?= GetUnicData($TblUser,"id_utilisateur = ".$data["id_utilisateur"],"nom"); ?></td>
					<td nowrap><?= GetUnicData($TblUser,"id_utilisateur = ".$data["id_utilisateur"],"prenom"); ?></td>
					<td nowrap><?= GetUnicData($TblUser,"id_utilisateur = ".$data["id_utilisateur"],"login_utilisateur");?></td>
					<td nowrap><?= GetUnicData($TblUser,"id_utilisateur = ".$data["id_utilisateur"],"pass_utilisateur"); ?></td>
					<td nowrap align="center"><input name="<?= $data["id_utilisateur"]; ?>" type="checkbox" value="<?= $data["id_utilisateur"]; ?>"<?=$Checked;?>></td>
				</tr>
<?
}
?>
			</table>

		</td>
	</tr>
</table>
<br>
<?
WriteBTNFormPop($ShortFileName);
?>
</form>

<?
// validation du formulaire
if ($_POST["submitAdd"] != "")
{
	$query = 	"INSERT INTO ".$TblUser." (id_client_fk, nom, prenom, login_utilisateur, pass_utilisateur)
				 VALUES(".$Log_id_client.", '".$_POST["nom"]."', '".$_POST["prenom"]."', '".$_POST["login_utilisateur"]."', '".$_POST["pass_utilisateur"]."')";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$id_utilisateur = mysql_insert_id();
	
	$RedirectFile = $FileName."&id_utilisateur=".$id_utilisateur;
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "<?=$RedirectFile;?>";
//-->
</SCRIPT>
<?
// validation du formulaire
}

		WriteBoxData2Begin("", "&nbsp;Ajout d'un utilisateur pour ce client", "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frmAdd" onsubmit="return CheckForm()">
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Nom</td>
				<td class="TDFormData"><input type="text" name="nom" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$nom;?>" size="53" maxlength="50"></td>
			</tr><tr>
				<td class="TDFormTitre">Prénom</td>
				<td class="TDFormData"><input type="text" name="prenom" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$prenom;?>" size="53" maxlength="50"></td>
			</tr><tr>
				<td class="TDFormTitre">Login</td>
				<td class="TDFormData"><input type="text" name="login_utilisateur" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$login_utilisateur;?>" maxlength="50"></td>
			</tr><tr>
				<td class="TDFormTitre">Password</td>
				<td class="TDFormData"><input type="text" name="pass_utilisateur" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$pass_utilisateur;?>" maxlength="50"></td>
			</tr>
		</table>
<?
			WriteBTNForm2Pop();
?>
		</form>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
function CheckForm()
{
	if (frmAdd.nom.value == "")
	{
		alert("Merci de saisir le nom de l'utilisateur");
		return false;
	}
}
//-->
</SCRIPT>
<?
		WriteBoxData2End();
?>

<? include "inc/bas_pop.php"; ?>

