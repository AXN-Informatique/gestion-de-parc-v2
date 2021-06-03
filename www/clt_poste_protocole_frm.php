<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut_pop.php";

$id_poste 			= $_GET["id_poste"];
$id_protocole_fk 	= $_GET["id_protocole_fk"];

$query = "SELECT nom_poste FROM t03_poste WHERE id_poste = ".$id_poste;
$result = mysql_query($query);
if (mysql_num_rows($result) > 0) {
    $data = mysql_fetch_array($result);
    $nom_ordinateur = $data["nom_poste"];
}

$NomPoste 	= GetUnicData($TblPoste, "id_poste = ".$id_poste, "nom_poste");
WriteTitrePage("Protocoles du poste : ".$NomPoste, "img_titre_carte.gif");

// validation du formulaire
if ($_POST["submit"] != "")
{
	if ($_POST["id_protocole_fk"] == "") { $id_protocole_fk = "NULL"; } else { $id_protocole_fk = $_POST["id_protocole_fk"]; }
	if ($_POST["dhcp"] == "")
	{
		$AdressIP 	= "'".$_POST["adresse_ip_1"].".".$_POST["adresse_ip_2"].".".$_POST["adresse_ip_3"].".".$_POST["adresse_ip_4"]."'";
		$DHCP		= 0;
	}
	else
	{
		$AdressIP 	= "adresse_ip";
		$DHCP		= 1;
	}
	// mise à jour
	if ( $_POST["hid_ModeMaJ"] == "upd")
	{
		$query = 	"UPDATE ".$TblPosteProto." SET id_protocole_fk = ".$id_protocole_fk.
					", adresse_ip = ".$AdressIP.", dhcp = ".$DHCP.", nom_ordinateur = '".$_POST["nom_ordinateur"]."', domaine = '".$_POST["domaine"]."'". 
					" WHERE id_poste_fk = ".$id_poste." AND id_protocole_fk = ".$id_protocole_fk;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblPosteProto." (id_poste_fk, id_protocole_fk, adresse_ip, dhcp, nom_ordinateur, domaine)
					 VALUES(".$id_poste.", ".$id_protocole_fk.", ".$AdressIP.", ".$DHCP.", '".$_POST["nom_ordinateur"]."', '".$_POST["domaine"]."')";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		//$id_poste_modele = mysql_insert_id();
		
		//$RedirectFile = $FileName."id_poste_fk=".$id_poste_fk;
	}
	// /ajout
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

if ( $id_protocole_fk != "")
{
	$query = "SELECT * FROM ".$TblPosteProto." WHERE id_poste_fk = ".$id_poste." AND id_protocole_fk = ".$id_protocole_fk;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_protocole_fk	= $data["id_protocole_fk"];
		$adresse_ip			= $data["adresse_ip"];
		$nom_ordinateur 	= $data["nom_ordinateur"];
		$domaine 			= $data["domaine"];
		$dhcp 				= $data["dhcp"];

        $ArrayIP = explode(".", $adresse_ip);
		
		$MsgErr = "";
	}
	else
	{
		$MsgErr = "<div align=\"center\" class=\"BOErr\">Erreur</div>";
	}
	
	$SousTitreRub = " Modification";
	$ModeMaJ	  = "upd";
}
else
{
	$SousTitreRub = " Création";
	$ModeMaJ	  = "add";
}
?>

<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
<?
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un protocole pour ce poste", "", "", "", "");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" _onsubmit="return CheckForm()">
		<input type="hidden" name="hid_ModeMaJ" value="<?=$ModeMaJ;?>">
		<table width="80%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Protocole</td>
				<td class="TDFormData">
					<select name="id_protocole_fk">
<?
$query = "SELECT * FROM ".$TblListe." WHERE famille = 'Protocole' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_liste"] == $id_protocole_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
					<option value="<?= $data["id_liste"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
					</select><? WriteIcoPopAddToListe("Protocole", "frm.id_protocole_fk"); ?>
				</td>
			</tr><tr>
				<td class="TDFormTitre" nowrap>Adresse IP</td>
				<td class="TDFormData" nowrap>
					<input type="text" name="adresse_ip_1" size="1" style="text-align:center;" maxlength="3" value="<?=$ArrayIP[0];?>">
					<input type="text" name="adresse_ip_2" size="1" style="text-align:center;" maxlength="3" value="<?=$ArrayIP[1];?>">
					<input type="text" name="adresse_ip_3" size="1" style="text-align:center;" maxlength="3" value="<?=$ArrayIP[2];?>">
					<input type="text" name="adresse_ip_4" size="1" style="text-align:center;" maxlength="3" value="<?=$ArrayIP[3];?>">
					<?= spacer(10, 1) ?>
					<input type="checkbox" name="dhcp" value="1" onclick="CheckIP(this.checked)"<? if ($dhcp == 1){ echo " checked"; }?>>&nbsp;DHCP
				</td>
			</tr><tr>
				<td class="TDFormTitre">Nom de l'ordinateur</td>
				<td class="TDFormData"><input type="text" name="nom_ordinateur" value="<?=$nom_ordinateur;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Domaine</td>
				<td class="TDFormData"><input type="text" name="domaine" value="<?=$domaine;?>"></td>
			</tr>
		</table>
<?
		WriteBTNFormPop($ShortFileName);
?>
		</form>
<?
		WriteBoxData2End();
?>
			</table>

		</td>
	</tr>
</table>
<br>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
function CheckIP(Coche)
{
	if (Coche == true)
	{
		frm.adresse_ip_1.disabled = true;
		frm.adresse_ip_2.disabled = true;
		frm.adresse_ip_3.disabled = true;
		frm.adresse_ip_4.disabled = true;
	}
	else
	{
		frm.adresse_ip_1.disabled = false;
		frm.adresse_ip_2.disabled = false;
		frm.adresse_ip_3.disabled = false;
		frm.adresse_ip_4.disabled = false;
	}
}

function CheckForm()
{
	/*
	if (frm.id_marque_fk.value == "")
	{
		alert("Merci de choisir la marque du poste");
		return false;
	}
	*/
}
//-->

<?
if ($dhcp == 1)
{
?>
CheckIP(true)
<?
}
?>

</SCRIPT>

<? include "inc/bas_pop.php"; ?>

