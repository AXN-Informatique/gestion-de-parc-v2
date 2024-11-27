<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

if ($LogProfil == "")	// connecté en tant que client
{
?>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
self.location.href = "index.php"
//-->
</SCRIPT>
<?
}

WriteTitrePage("Clients utilisateurs de l'Extranet", "ico_fiche_client.gif");

$id_client = $_GET["id_client"];

// validation du formulaire
if ($_POST["Enregistrer"] != "")
{
	$id_tech_validation		= 	($_POST["id_tech_validation"]) 	?	"'".$_POST["id_tech_validation"]."'" : "NULL" ;
	$date_validation		=	($_POST["date_validation"])		?	"'".datefrtous($_POST["date_validation"])."'" : "NULL" ;
	$post_actif = 0;
	if($_POST["actif"] == 1) $post_actif = 1;
	// mise à jour

    $app_login = $_POST["app_login"] ?"'" . $_POST["app_login"] . "'": 'null';
    $app_password = $_POST["app_password"] ?"'" . encrypt(stripslashes($_POST["app_password"])) . "'": 'null';
    $app_login_adm = $_POST["app_login_adm"] ?"'" . $_POST["app_login_adm"] . "'": 'null';
    $app_password_adm = $_POST["app_password_adm"] ?"'" . encrypt(stripslashes($_POST["app_password_adm"])) . "'": 'null';


	if ( $id_client != "")
	{
	    $query = 	"UPDATE ".$TblClient." SET raison_sociale = '".$_POST["raison_sociale"]."', adresse = '".$_POST["adresse"]."', ".
					"cp = '".$_POST["cp"]."', ville = '".$_POST["ville"]."', tel = '".$_POST["tel"]."', fax = '".$_POST["fax"]."', ". 
					"mail = '".$_POST["mail"]."', site = '".$_POST["site"]."', actif = '".$post_actif."', client_complexe = ".$_POST["client_complexe"].", ".
					"app_login = " . $app_login . " , app_password = " . $app_password . ", ".
					"app_login_adm = " . $app_login_adm . ", app_password_adm = " . $app_password_adm . ", mail_adm_client = '".$_POST["mail_adm_client"]."',
					id_tech_validation = ".$id_tech_validation.", date_validation = ".$date_validation.", email_suppl = '".$_POST["email_suppl"]."', code_prospect = '".$_POST["code_prospect"]."'
					 WHERE id_client = ".$id_client;

		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblClient." (raison_sociale, adresse, cp, ville, tel, fax, mail, site, client_complexe, app_login, app_password, app_login_adm, app_password_adm, mail_adm_client, date_creation, actif, id_tech_validation, date_validation, email_suppl, code_prospect)
					 VALUES('".$_POST["raison_sociale"]."', '".$_POST["adresse"]."', '".$_POST["cp"]."', '".$_POST["ville"]."', ". 
					 "'".$_POST["tel"]."', '".$_POST["fax"]."', '".$_POST["mail"]."', '".$_POST["site"]."', ".$_POST["client_complexe"].", 
					 $app_login , $app_password, $app_login_adm, $app_password_adm, ".
					 "'".$_POST["mail_adm_client"]."', '".dateFRtoUS(date("d/m/Y"))."', '".$post_actif."',".$id_tech_validation.", ".$date_validation.", '".$_POST["email_suppl"]."', '".$_POST["code_prospect"]."')";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_client = mysql_insert_id();
		
		$RedirectFile = $FileName."id_client=".$id_client;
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

if ( $id_client != "")
{
	$query = "SELECT * FROM ".$TblClient." WHERE id_client = ".$id_client;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_client 			= $data["id_client"];
		$raison_sociale 	= $data["raison_sociale"];
		$adresse 			= $data["adresse"];
		$cp 				= $data["cp"];
		$ville 				= $data["ville"];
		$tel 				= $data["tel"];
		$fax 				= $data["fax"];
		$mail 				= $data["mail"];
		$site 				= $data["site"];
		$actif              = $data["actif"];
		$client_complexe	= $data["client_complexe"];
		$app_login 			= $data["app_login"];
		$app_password 		= $data["app_password"] ? decrypt($data["app_password"]) : '';
		$app_login_adm 		= $data["app_login_adm"];
		$app_password_adm	= $data["app_password_adm"] ? decrypt($data["app_password_adm"]) : '';
		$mail_adm_client	= $data["mail_adm_client"];
		$id_tech_validation	= $data["id_tech_validation"];
		$date_validation	= dateUStoFR($data["date_validation"]);
		$date_creation 		= dateUStoFR($data["date_creation"]);
		$email_suppl		= $data["email_suppl"];
		$code_prospect		= $data["code_prospect"];
		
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
	$actif = 1; // actif par défaut à la création
}

$FormSeparator = "<tr><td colspan=\"2\" style=\"border-top:solid 1px #E0AD37;\"><img src=\"img/_.gif\"></td></tr>";
?>

<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td>
			<table border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td align="center" class="TDTitreBoxData">
						&nbsp;<img src="img/ico_acces_rapide.gif" align="absmiddle">&nbsp;Accès rapide
						<select name="quick_nom_client" onchange="self.location.href='<?=$ShortFileName;?>?id_client='+this.value">
							<option value="">Choisissez un client</option>
							<option value="">-----------------------------</option>
<?
$query = "SELECT * FROM ".$TblClient." ORDER BY raison_sociale";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($data["id_client"] == $id_client) { $Selected = " selected"; } else { $Selected = ""; }
?>
							<option value="<?= $data["id_client"]; ?>"<?=$Selected;?>><?= $data["raison_sociale"]; ?></option>
<?
}
?>
						</select>&nbsp;
					</td>
				</tr>
			</table>
			<br>
<?
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un client", "", "ico_new.gif", "Nouveau client", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<input type="password" hidden></input> <!-- ajout pour palier à l'autocomplete sur le champ password dans ce formulaire -->
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Raison sociale</td>
				<td class="TDFormData"><input type="text" name="raison_sociale" class="<?=$ClassForm;?>" value="<?=$raison_sociale;?>" size="53" maxlength="50"></td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Adresse</td>
				<td class="TDFormData"><textarea cols="40" rows="4" name="adresse"><?=$adresse;?></textarea></td>
			</tr><tr>
				<td class="TDFormTitre">CP Ville</td>
				<td class="TDFormData">
					<input type="text" name="cp" class="<?=$ClassForm;?>" value="<?=$cp;?>" size="3" maxlength="5"><?= spacer(3, 1) ?>
					<input type="text" name="ville" class="<?=$ClassForm;?>" value="<?=$ville;?>" size="45" maxlength="100">
				</td>
			</tr><tr>
				<td class="TDFormTitre">Tél.</td>
				<td class="TDFormData"><input type="text" name="tel" class="<?=$ClassForm;?>" value="<?=$tel;?>" size="10" maxlength="10"></td>
			</tr><tr>
				<td class="TDFormTitre">Fax.</td>
				<td class="TDFormData"><input type="text" name="fax" class="<?=$ClassForm;?>" value="<?=$fax;?>" size="10" maxlength="10"></td>
			</tr><tr>
				<td class="TDFormTitre">Mail</td>
				<td class="TDFormData"><input type="text" name="mail" class="<?=$ClassForm;?>" value="<?=$mail;?>" size="53" maxlength="100"></td>
			</tr><tr>
				<td class="TDFormTitre">Site internet</td>
				<td class="TDFormData"><input type="text" name="site" class="<?=$ClassForm;?>" value="<?=$site;?>" size="53" maxlength="100"></td>
			</tr><tr>
				<td class="TDFormTitre">Date de création</td>
				<td class="TDFormData"><input type="text" name="date_creation" class="inputReadOnly" reaadonly size="10" value="<?=$date_creation;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="actif" value="1"<?php if($actif == "1") { ?> checked <?php } ?>></td>
			</tr><tr>
				<td class="TDFormTitre">Code prospect</td>
				<td class="TDFormData"><input type="text" name="code_prospect" size="53" value="<?=$code_prospect;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Email suppl.<br>(envoi des<br>interventions)</td>
				<td class="TDFormData"><input type="text" name="email_suppl" size="53" value="<?=$email_suppl;?>"></td>
			</tr><tr>
				<td class="TDFormTitre">Site(s)&nbsp;<img src="img/ico_plus_on.gif" onMouseOver="this.src='img/ico_plus_over.gif'" onMouseOut="this.src='img/ico_plus_on.gif'" class="ImgClick" alt="Ajouter un site à ce client" align="absmiddle" onclick="popup('clt_site_pop.php?id_client=<?=$id_client;?>', 'pop_AddTo_site', 'yes', 400, 300, 'yes', 1)"></td>
				<td class="TDFormData">
					<table width="100%" border="0" cellspacing="01" cellpadding="0">
						<tr class="TDDataListTitre">
							<td nowrap>Nom</td>
							<td nowrap>Adresse</td>
							<td nowrap>CP Ville</td>
							<td nowrap>Actif</td>
						</tr>
<?
if ($id_client != ""){
	$query = "SELECT * FROM ".$TblSite." WHERE id_client_fk = ".$id_client;
	$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
	while ($data = mysql_fetch_array($result))
	{
		if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
		if (is_null($data["site_actif"]) || $data["site_actif"] == 0) { $ImgActif = "&nbsp;"; $Class = "TDDataListInactif"; }
		else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
?>
						<tr class="<?=$Class;?>">
							<td nowrap><?= $data["nom_site"]; ?></td>
							<td nowrap><?= $data["adresse"]; ?></td>
							<td nowrap><?= $data["cp"]." ".$data["ville"]; ?></td>
							<td align="center"><?= $ImgActif; ?></td>
						</tr>
<?
	}
}
?>
					</table>
				</td>
			</tr><tr>
				<td class="TDFormTitre" colspan="2">
					Gestion de parc validée par 
<?php
						$sql	=	"
									SELECT
										id_intervenant, CONCAT(nom, ' ', prenom) as intervenant
									FROM t98_intervenant
									ORDER BY
										nom, prenom
									";
						$result	=	mysql_query($sql) or die("Erreur :".mysql_error()."<br>".$sq);
?>
					<select name="id_tech_validation">
						<option></option>
<?php
						while ($data = mysql_fetch_array($result)){
							$seleceted	=	($id_tech_validation == $data["id_intervenant"]) ? "selected" : "" ;
							echo "<option value='".$data["id_intervenant"]."' ".$seleceted.">".$data["intervenant"]."</option>";
						}
?>
					</select>
					le <input type="text" name="date_validation" type="date_validation" size="8" ondblclick="this.value='<?php echo date('d/m/Y')?>';" value="<?=$date_validation;?>"></td>
			</tr>
			<?=$FormSeparator;?>
			<tr>
		</table>
		<table _width="100%" border="0" cellspacing="02" cellpadding="0" _align="center">
			<tr>
				<td class="TDFormTitre" colspan="2" bgcolor="#F3F3EF" _style="padding:4px;"><img src="img/img_titre_utilisateur.gif" align="absmiddle">&nbsp;Configuration de l'utilisation client</td>
				<td class="TDFormData">&nbsp;</td>
			</tr><tr>
				<td class="TDFormData" colspan="2">
					<input type="radio" name="client_complexe" id="client_complexe_1" value="1"<? if ($client_complexe == 1) { ?> checked<? } ?> onclick="SetBoldStyle();"><span id="spanClinetComplex_1" onclick="frm.client_complexe_1.click();" style="cursor:default;<? if ($client_complexe == 1) { ?>font-weight:bold;<? } ?>">Administrateur + Utilisateur</span><br>
					<input type="radio" name="client_complexe" id="client_complexe_0" value="0"<? if ($client_complexe == 0 || $id_client == "") { ?> checked<? } ?> onclick="SetBoldStyle();"><span id="spanClinetComplex_0" onclick="frm.client_complexe_0.click();" style="cursor:default;<? if ($client_complexe == 0 || $id_client == "") { ?>font-weight:bold;<? } ?>">Utilisateur seulement</span>
				</td>
				<td class="TDFormData">&nbsp;</td>
			</tr><tr>
				<td class="TDFormTitre" _width="50%">
<?
					WriteBoxData2Begin("", "Utilisateur", "", "", "", "");
?>
					<table border="0" cellspacing="02" cellpadding="0">
						<tr>
							<td class="TDFormTitre">Login</td>
							<td class="TDFormData"><input type="text" name="app_login" class="<?=$ClassForm;?>" value="<?=$app_login;?>" maxlength="20"></td>
						</tr><tr>
							<td class="TDFormTitre">Mot de passe <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
							<td class="TDFormData">
                                <input type="password" id="app_password" name="app_password" data-hide class="<?=$ClassForm;?>" value="<?=$app_password;?>" maxlength="20">
                            </td>
						</tr>
					</table>
<?
					WriteBoxData2End();
?>
				</td>
				<td class="TDFormTitre" _width="50%">
					<div name="LoginAdminBox" id="LoginAdminBox">
<?
					WriteBoxData2Begin("", "Administrateur", "", "", "", "");
?>
					<table border="0" cellspacing="02" cellpadding="0">
						<tr>
							<td class="TDFormTitre">Login</td>
							<td class="TDFormData"><input type="text" name="app_login_adm" class="<?=$ClassForm;?>" value="<?=$app_login_adm;?>" maxlength="20"></td>
						</tr><tr>
							<td class="TDFormTitre">Mot de passe <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
							<td class="TDFormData">
                                <input type="password" id="app_password_adm" name="app_password_adm" data-hide class="<?=$ClassForm;?>" value="<?=$app_password_adm;?>" maxlength="20">
                            </td>
						</tr><tr>
							<td class="TDFormTitre">Mail</td>
							<td class="TDFormData"><input type="text" name="mail_adm_client" class="<?=$ClassForm;?>" value="<?=$mail_adm_client;?>" maxlength="100"></td>
						</tr>
					</table>
<?
					WriteBoxData2End();
?>
					</div>
				</td>
				<td class="TDFormData" valign="top" width="30%">
					<div name="LoginAdminInfoBox" id="LoginAdminInfoBox">
					Si vous spécifiez un administrateur client et un utilisateur client, ils doivent avoir des identifiants de connexion différents.<br><br>
					En outre, l'e-mail de administrateur client est obligatoire.
					</div>
				</td>
			</tr>
		</table>
		<br>
        <? if ($id_client) { include 'partials/forms/afficher_cacher_button.php'; } ?>

		<div align="center">
			<input type="submit" name="Enregistrer" value="Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
			<input type="reset" name="Annuler" value="Annuler" class="BTNAnnulOff" onMouseOver="this.className='BTNAnnulOver';" onMouseOut="this.className='BTNAnnulOff';">
			<input type="button" name="Nouveau" value="Nouveau" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='<?=$ShortFileName;?>'">
		</div>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
SetBoldStyle();
function SetBoldStyle()
{
	if (frm.client_complexe_1.checked == true)
	{
		spanClinetComplex_1.style.fontWeight = "bold";
		spanClinetComplex_0.style.fontWeight = "normal";
		LoginAdminBox.style.visibility		 = "visible";
		LoginAdminInfoBox.style.visibility	 = "visible";
	}
	else
	{
		spanClinetComplex_0.style.fontWeight = "bold";
		spanClinetComplex_1.style.fontWeight = "normal";
		LoginAdminBox.style.visibility		 = "hidden";
		LoginAdminInfoBox.style.visibility	 = "hidden";
	}
}
//-->
</SCRIPT>
		</form>
<?
		// concaténation des login pour éviter les doublons (contrôle en javascript pour éviter le rechargement de la page)
		$LoginList = "";
		if ($id_client == "") 	{ $query = "SELECT app_login FROM ".$TblClient; }
		else 					{ $query = "SELECT app_login FROM ".$TblClient." WHERE id_client <> ".$id_client; }
		$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		while ($data = mysql_fetch_array($result))
		{
			$LoginList .= "[".$data["app_login"]."]";
		}
		// /concaténation des login pour éviter les doublons (contrôle en javascript pour éviter le rechargement de la page)
?>

<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
function CheckForm()
{
	var LoginList = "<?=$LoginList;?>";
	
	// raison sociale obligatoire
	if (frm.raison_sociale.value == "") { alert("Merci de saisir la raison sociale du client"); return false; }
	// login obligatoire + non existant en BDD
	if (frm.app_login.value == "") { alert("Merci de saisir le login Utilisateur client"); return false; }
	else { if (LoginList.indexOf("[" + frm.app_login.value + "]") != -1) { alert("Le login Utilisateur client existe déjà.\nMerci d'en saisir un autre."); return false; } }
	// mot de passe obligatoire
	if (frm.app_password.value == "") { alert("Merci de saisir le mot de passe Utilisateur client"); return false; }
	
	// contrôles si le client est en mode complexe : admin + user
	if (frm.client_complexe_1.checked == true)
	{
		// 1. login admin obligatoire
		if (frm.app_login_adm.value == "") { alert("Merci de saisir le login Adminsitrateur client"); return false; }
		else
		{
			// 2. login non existant en BDD
			if (LoginList.indexOf("[" + frm.app_login_adm.value + "]") != -1) { alert("Le login Adminsitrateur client existe déjà.\nMerci d'en saisir un autre."); return false; }
			// 3. login admin <> login user
			if (frm.app_login_adm.value == frm.app_login.value) { alert("Le login Adminsitrateur client est le même que le login Utilisateur client.\nMerci d'en saisir un autre."); return false; }
		}
		// 4. pass admin obligatoire
		if (frm.app_password_adm.value == "") { alert("Merci de saisir le mot de passe Adminsitrateur client"); return false; }
		// 5. pass admin <> pass user
		if (frm.app_password_adm.value == frm.app_password.value) { alert("Le mot de passe Adminsitrateur client est le même que le mot de passe Utilisateur client.\nMerci d'en saisir un autre."); return false; }
		// 6. mail admin client obligatoire + format
		return CheckMail(frm.mail_adm_client, "Mail Administrateur client", true);
	}
}
//-->
</SCRIPT>

<?
		WriteBoxData2End();
?>
			<br>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Raison sociale</td>
					<td nowrap>CP Ville</td>
					<td nowrap>Tél.</td>
					<td nowrap>Créé le</td>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
		$query = "SELECT * FROM ".$TblClient." ORDER BY raison_sociale";
		$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		while ($data = mysql_fetch_array($result))
		{
			if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
			if ($_GET['id_client'] == $data["id_client"]){$Class = "TDDataListOver";}
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer" onclick="self.location.href='<?=$ShortFileName;?>?id_client=<?= $data["id_client"]; ?>'">
					<td nowrap><?= $data["raison_sociale"]; ?></td>
					<td nowrap><?= $data["cp"]." ".$data["ville"]; ?></td>
					<td nowrap><?= $data["tel"]; ?></td>
					<td nowrap><?= dateUStoFR($data["date_creation"]); ?></td>
					<!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_client=<?= $data["id_client"]; ?>'"></td> -->
				</tr>
<?
		}
?>
			</table>

		</td>
	</tr>
</table>
<br>
<script src="js/toggleVisibility.js"></script>
<? include "inc/bas.php"; ?>

