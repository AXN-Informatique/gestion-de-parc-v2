<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Utilisateurs des postes", "img_titre_utilisateur.gif");

$id_utilisateur = $_GET["id_utilisateur"];

// validation du formulaire
if ($_POST["nom"] != "")
{
    $passUtilisateur = encrypt(stripslashes($_POST["pass_utilisateur"]));
    $commentaireUtilisateur = encrypt(stripslashes($_POST["commentaire_utilisateur"]));
    $motDePasse = encrypt(stripslashes($_POST["mot_de_passe"]));
    $mailAliases = encrypt(stripslashes($_POST["mail_aliases"]));
    $commentaireMail = encrypt(stripslashes($_POST["commentaire_mail"]));

	// mise à jour
	if ( $id_utilisateur != "")
	{
		$query = 	"UPDATE ".$TblUser." SET nom = '".$_POST["nom"]."', prenom = '".$_POST["prenom"]. 
					"', login_utilisateur = '".$_POST["login_utilisateur"]."', pass_utilisateur = '".$passUtilisateur.
					"', adresse_mail = '".$_POST["adresse_mail"]."' , nom_compte = '".$_POST["nom_compte"].
					"', mot_de_passe = '".$motDePasse.
					"', commentaire_utilisateur = '".$commentaireUtilisateur."', mail_aliases = '".$mailAliases.
					"', mail_redirections = '".encrypt($_POST["mail_redirections"])."', commentaire_mail = '".$commentaireMail.
					"', t02_actif = '".$_POST["t02_actif"]."' 
					WHERE id_utilisateur = ".$id_utilisateur;
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$RedirectFile = $FileName;
	}
	// /mise à jour
	
	// ajout
	else
	{
		$query = 	"INSERT INTO ".$TblUser." (id_client_fk, nom, prenom, login_utilisateur, pass_utilisateur, adresse_mail, nom_compte, mot_de_passe, 
					 commentaire_utilisateur, mail_aliases, mail_redirections, commentaire_mail) 
					 VALUES(".$Log_id_client.", '".$_POST["nom"]."', '".$_POST["prenom"]."', '".$_POST["login_utilisateur"]."', '".$passUtilisateur."', 
					 '".$_POST["adresse_mail"]."', '".$_POST["nom_compte"]."', '".$motDePasse."', 
					 '".$commentaireUtilisateur."', '".$mailAliases."', '".encrypt($_POST["mail_redirections"])."', '".$commentaireMail."')";
		mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
		$id_utilisateur = mysql_insert_id();
		
		$RedirectFile = $FileName."id_utilisateur=".$id_utilisateur;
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

if ( $id_utilisateur != "")
{
	$query = "SELECT * FROM ".$TblUser." WHERE id_utilisateur = ".$id_utilisateur;
	$result = mysql_query($query);
	if (mysql_num_rows($result) > 0)
	{
		$data = mysql_fetch_array($result);
		$id_utilisateur 			= $data["id_utilisateur"];
		$nom 						= $data["nom"];
		$prenom 					= $data["prenom"];
		$login_utilisateur 			= $data["login_utilisateur"];
		$pass_utilisateur 			= $data["pass_utilisateur"] ? decrypt($data["pass_utilisateur"]) : '';
		$adresse_mail	 			= $data["adresse_mail"];
		$nom_compte 				= $data["nom_compte"];
		$mot_de_passe 				= $data["mot_de_passe"] ? decrypt($data["mot_de_passe"]) : '';
		$commentaire_utilisateur 	= $data["commentaire_utilisateur"] ? decrypt($data["commentaire_utilisateur"]) : '';
		$mail_aliases 				= $data["mail_aliases"] ? decrypt($data["mail_aliases"]) : '';
		$mail_redirections 			= $data["mail_redirections"] ? decrypt($data["mail_redirections"]) : '';
		$commentaire_mail 			= $data["commentaire_mail"] ? decrypt($data["commentaire_mail"]) : '';
		$t02_actif		 			= $data["t02_actif"];
		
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
		WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un utilisateur de poste", "", "ico_new.gif", "Nouvel utilisateur de poste", "self.location.href='".$ShortFileName."'");
?>
		<form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
		<input type="password" hidden></input> <!-- ajout pour palier à l'autocomplete sur le champ password dans ce formulaire -->
		<table width="100%" border="0" cellspacing="02" cellpadding="0">
			<tr>
				<td class="TDFormTitre">Nom</td>
				<td class="TDFormData"><input type="text" name="nom" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$nom;?>" size="53" maxlength="50"></td>
			</tr><tr>
				<td class="TDFormTitre">Prénom</td>
				<td class="TDFormData"><input type="text" name="prenom" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$prenom;?>" size="53" maxlength="50"></td>
			</tr><tr>
				<td class="TDFormTitre">Login</td>
				<td class="TDFormData"><input type="text" name="login_utilisateur" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?if ($ReadOnly == ""){echo $login_utilisateur;}elseif ($id_utilisateur  !=  "" and $login_utilisateur != ""){echo "****";}?>" maxlength="50"></td>
			</tr><tr>
				<td class="TDFormTitre">Password <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
				<td class="TDFormData">
                    <input type="password" autocomplete="off" id="pass_utilisateur" name="pass_utilisateur" data-hide class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?if ($ReadOnly == ""){echo $pass_utilisateur;}elseif ($id_utilisateur  !=  "" and $login_utilisateur != ""){echo "****";}?>" maxlength="50">
                </td>
			</tr><tr>
				<td class="TDFormTitre">Commentaire utilisateur <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
				<td class="TDFormData">
                    <textarea cols="40" rows="3" id="commentaire_utilisateur" name="commentaire_utilisateur" data-hide class="<?=$ClassForm;?>" <?=$ReadOnly;?>><? echo $commentaire_utilisateur; ?></textarea>
                </td>
			</tr><tr>
				<td class="TDFormTitre" colspan="2" style="border-top: solid 1 px;padding-top:10px;">Compte de messagerie</td>
			</tr><tr>
				<td class="TDFormTitre" style="padding-top:15px;">Adresse e-mail</td>
				<td class="TDFormData" style="padding-top:15px;"><input type="text" name="adresse_mail" size="50" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$adresse_mail;?>" maxlength="50"></td>
			</tr><tr>
				<td class="TDFormTitre">Compte</td>
				<td class="TDFormData"><input type="text" name="nom_compte" size="50" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$nom_compte;?>" maxlength="50"></td>
			</tr><tr>
				<td class="TDFormTitre">Mot de passe <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
				<td class="TDFormData">
                    <input type="password" id="mot_de_passe" name="mot_de_passe" data-hide class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?if ($ReadOnly == ""){echo $mot_de_passe;}elseif ($id_utilisateur  !=  "" and $mot_de_passe != ""){echo "****";}?>" maxlength="50">
                </td>
			</tr><tr>
				<td class="TDFormTitre">Aliases <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
				<td class="TDFormData" style="font-size:10px;">
                    <textarea cols="40" rows="3" id="mail_aliases" name="mail_aliases" data-hide class="<?=$ClassForm;?>" <?=$ReadOnly;?>><? echo $mail_aliases; ?></textarea>
                    <div>format : alias => user</div>
                </td>
			</tr><tr>
				<td class="TDFormTitre">Redirections</td>
				<td class="TDFormData" style="font-size:10px;">
                    <textarea cols="40" rows="3" id="mail_redirections" name="mail_redirections" data-hide class="<?=$ClassForm;?>" <?=$ReadOnly;?>><? echo $mail_redirections; ?></textarea>
                    <div>format : user => user@wanadoo.fr</div>
                </td>
			</tr><tr>
				<td class="TDFormTitre">Commentaire messagerie <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
				<td class="TDFormData" style="font-size:10px;">
                    <textarea cols="40" rows="3" id="commentaire_mail" name="commentaire_mail" data-hide class="<?=$ClassForm;?>" <?=$ReadOnly;?>><? echo $commentaire_mail; ?></textarea>
                    <div>ou autres comptes pop</div>
                </td>
			</tr><tr>
				<td class="TDFormTitre" valign="top">Actif</td>
				<td class="TDFormData"><input type="checkbox" name="t02_actif"  value="1"<? if($t02_actif == "1") { ?> checked<? } ?> <?=$Disabled;?> ></td>
			</tr>
		</table>
		<br>
<?
if ($id_utilisateur) { include 'partials/forms/afficher_cacher_button.php'; }

if ($ReadOnly == "") { WriteBTNForm(true, $ShortFileName); }
?>
		</form>
<?
		WriteBoxData2End();
?>
			<br>
			<table width="100%" border="0" cellspacing="01" cellpadding="0">
				<tr class="TDDataListTitre">
					<td nowrap>Nom</td>
					<td nowrap>Prénom</td>
					<td nowrap>Login</td>
					<td nowrap>Adresse messagerie</td>
					<td nowrap align="center">Actif</td>
					<!-- <td nowrap align="center">Modif.</td> -->
				</tr>
<?
$query = "SELECT * FROM ".$TblUser.$SQL_WhereClient." ORDER BY t02_actif DESC, nom";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
	if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
	if ($_GET['id_utilisateur'] == $data["id_utilisateur"]){$Class = "TDDataListOver";}
	if (is_null($data["t02_actif"]) || $data["t02_actif"] == 0) { $ImgActif = "&nbsp;"; $data["t02_actif"] = 0; $Class = "TDDataListInactif"; }
	else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
?>
				<tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_utilisateur=<?= $data["id_utilisateur"]; ?>'">
					<td nowrap><?= $data["nom"]; ?></td>
					<td nowrap><?= $data["prenom"]; ?></td>
					<td nowrap><?if ($ReadOnly == ""){echo $data["login_utilisateur"];}elseif ($data["login_utilisateur"] != ""){echo "****";}?></td>
					<td nowrap><?= $data["adresse_mail"]; ?></td>
					<td nowrap align="center"><?= $ImgActif; ?></td>
					<!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_utilisateur=<?= $data["id_utilisateur"]; ?>'"></td> -->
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
	if (frm.nom.value == "")
	{
		alert("Merci de saisir le nom de l'utilisateur");
		return false;
	}
}
//-->
</SCRIPT>
<script src="js/toggleVisibility.js"></script>
<? include "inc/bas.php"; ?>

