<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_poste = $_GET["id_poste"];

$NomPoste 	= GetUnicData($TblPoste, "id_poste = ".$id_poste, "nom_poste");
WriteTitrePage("Écrans du poste : ".$NomPoste, "img_titre_ecran.gif");

// validation du formulaire
if ($_POST["submit"] != "")
{
$query = "SELECT * FROM ".$TblEcran;
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($_POST[$data["id_ecran"]] != "")
	{
		if (GetRecordCount($TblPosteEcran, "id_poste_fk = ".$id_poste." AND id_ecran_fk = ".$data["id_ecran"]) == 0)
		{
			$query = 	"INSERT INTO ".$TblPosteEcran." (id_poste_fk, id_ecran_fk)
						 VALUES(".$id_poste.", ".$data["id_ecran"].")";
			mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		}
	}
	else
	{
		$query = 	"DELETE FROM ".$TblPosteEcran." WHERE id_poste_fk = ".$id_poste." AND id_ecran_fk = ".$data["id_ecran"];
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
// validation du formulaire
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
opener.location.reload();
self.close();
</SCRIPT>
<?
}

?>

<form action="<?= $FileName ?>" method="post" name="frm">
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
		WriteBoxData2Begin("", "&nbsp;Liste des écrans installés sur le poste", "", "", "", "");
?>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Marque</td>
					<td nowrap>Modèle</td>
					<td nowrap>Taille</td>
					<td nowrap align="center"><img src="img/ico_checkbox_titre.gif" alt="" border="0"></td>
				</tr>
<?
$query =
"SELECT DISTINCT id_ecran, libelle, modele_ecran, taille_ecran
FROM ".$TblEcran."
LEFT JOIN ".$TblPosteEcran."
ON id_ecran_fk = id_ecran
LEFT JOIN ".$TblListe."
ON id_liste = id_marque_ecran_fk
WHERE (t09_actif = '1' or id_poste_fk = ".$_GET["id_poste"].")
ORDER BY libelle, modele_ecran";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if (GetRecordCount($TblPosteEcran, "id_poste_fk = ".$id_poste." AND id_ecran_fk = ".$data["id_ecran"]) > 0) { $Checked = " checked"; }
	else { $Checked = ""; }
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'">
					<td nowrap><?= $data["libelle"]; ?></td>
					<td nowrap><?= $data["modele_ecran"]; ?></td>
					<td nowrap><?= $data["taille_ecran"]; ?></td>
					<td nowrap align="center"><input name="<?= $data["id_ecran"]; ?>" type="checkbox" value="<?= $data["id_ecran"]; ?>"<?=$Checked;?>></td>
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
MSG("Attention ! La validation de ce formulaire réactualisera votre fenêtre principale. Si vos saisies n'ont pas été enregistrées, elles seront perdues.", "");
?>
</form>

<?
// validation du formulaire
if ($_POST["submitAdd"] != "")
{
	
	if ($_POST["id_marque_ecran_fk"] == "") { $id_marque_ecran_fk = "NULL"; } else { $id_marque_ecran_fk = $_POST["id_marque_ecran_fk"]; }
	$query = 	"INSERT INTO ".$TblEcran." (id_marque_ecran_fk, modele_ecran, taille_ecran)
				 VALUES(".$id_marque_ecran_fk.", '".$_POST["modele_ecran"]."', '".$_POST["taille_ecran"]."')";
	mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	$id_ecran = mysql_insert_id();
	
	$RedirectFile = $FileName."&id_ecran=".$id_ecran;
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "<?=$RedirectFile;?>";
//-->
</SCRIPT>
<?
}

WriteBoxData2Begin("", "&nbsp;Ajout d'un écran", "", "", "", "");
?>
<form action="<?= $FileName ?>" method="post" name="frmAdd" onsubmit="return CheckForm()">
<table width="50%" border="0" cellspacing="02" cellpadding="0">
	<tr>
		<td class="TDFormTitre">Marque</td>
		<td class="TDFormData">
			<select name="id_marque_ecran_fk">
				<option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'marque' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_marque_ecran_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
			<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
			</select><? WriteIcoPopAddToListe("marque", "frm.id_marque_ecran_fk"); ?>
		</td>
	</tr><tr>
		<td class="TDFormTitre">Modèle</td>
		<td class="TDFormData"><input type="text" name="modele_ecran" size="10" value="<?=$modele_ecran;?>"></td>
	</tr><tr>
		<td class="TDFormTitre">Taille</td>
		<td class="TDFormData"><input type="text" name="taille_ecran" size="10" style="text-align:right;" value="<?=$taille_ecran;?>"> pouces</td>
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
	if (frmAdd.id_marque_ecran_fk.value == "")
	{
		alert("Merci de choisir la marque de l'écran");
		return false;
	}
}
//-->
</SCRIPT>
<?
WriteBoxData2End();
?>

<? include "inc/bas_pop.php"; ?>

