<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Gestion des paramètres", "");

// validation du formulaire de création
if ($_POST["creer"] != "")
{
    $sql = "INSERT INTO ".$TblParametres." (code, libelle, valeur) VALUES('".$_POST["code"]."', '".$_POST["libelle"]."', '".$_POST["valeur"]."')";
    mysql_query($sql) or ERROR(mysql_error()."<br><br>".$sql);
}

//validation du formulaire d'édition
if ($_POST["modifier"] != "")
{
    $nombre_parametres = GetRecordCount($TblParametres, "");
  
    for ($i = 1 ; $i <= $nombre_parametres ; $i++)
    {
        $query = 	"UPDATE ".$TblParametres." SET
        					libelle  = '".$_POST['libelle-'.$i]."',
        					valeur 	 = '".$_POST['valeur-'.$i]."'
        		     WHERE id = ".$i;
        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    }
}

if (!empty($_SESSION["Log_login"]) && $LogProfil == "ADM")
{
    $query = "SELECT id, code, libelle, valeur FROM ".$TblParametres;
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    
    $FormSeparator = "<tr><td colspan=\"10\" style=\"border-top:solid 1px #E0AD37;\"><img src=\"img/_.gif\"></td></tr>";
?>
    <table width="95%" align="center" border="0" cellspacing="0" cellpadding="0" _style="border:solid 1px Red;">
        <tr>
            <td>
                <? WriteBoxData2Begin("", "Création d'un paramètre", "", "", "Création d'un paramètre"); ?>
                <form action="" method="post" name="creer-parametre">
                    <table width="100%" border="0" cellspacing="02" cellpadding="0">
                        <tr>
                            <td class="TDFormTitre" valign="top" width="250px">Code :</td>
                            <td class="TDFormData"><input type="text" name="code" id="code" size="40" /></td>
                        </tr>
                        <tr>
                            <td class="TDFormTitre" valign="top" width="250px">Libellé :</td>
                            <td class="TDFormData"><input type="text" name="libelle" id="libelle" size="40" /></td>
                        </tr>
                        <tr>
                            <td class="TDFormTitre" valign="top" width="250px">Valeur :</td>
                            <td class="TDFormData">
                                <textarea name="valeur" id="valeur" rows="7" cols="40"></textarea>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2" align="center">
                                <br />
                                <input type="submit" name="creer" value="Créer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';" />
                            </td>
                        </tr>
                   </table>
                </form>
                <?php WriteBoxData2End(); ?>
            </td>
        </tr>
    </table>
<?php
    if (mysql_num_rows($result) > 0)
    {
?>
        <br />
        <table width="95%" align="center" border="0" cellspacing="0" cellpadding="0" _style="border:solid 1px Red;">
            <tr>
                <td>
                    <? WriteBoxData2Begin("", "Edition des paramètres", "", "", "Edition des paramètres"); ?>
                    <form action="" method="post" name="modifier-parametres">
                        <table width="100%" border="0" cellspacing="02" cellpadding="0">
                             <?php while ($donnees = mysql_fetch_array($result)) { ?>
                                <tr>
                                    <td class="TDFormTitre" valign="top" width="250px">Code :</td>
                                    <td class="TDFormData"><input type="text" name="code-<?php echo $donnees['id']; ?>" id="code-<?php echo $donnees['id']; ?>" disabled="disabled" size="40" value="<?php echo $donnees['code']; ?>" /></td>
                                </tr>
                                <tr>
                                    <td class="TDFormTitre" valign="top" width="250px">Libellé :</td>
                                    <td class="TDFormData"><input type="text" name="libelle-<?php echo $donnees['id']; ?>" id="libelle-<?php echo $donnees['id']; ?>" size="40" value="<?php echo $donnees['libelle']; ?>" /></td>
                                </tr>
                                <tr>
                                    <td class="TDFormTitre" valign="top" width="250px">Valeur :</td>
                                    <td class="TDFormData">
                                        <textarea name="valeur-<?php echo $donnees['id']; ?>" id="valeur-<?php echo $donnees['id']; ?>" rows="7" cols="40"><?php echo $donnees['valeur']; ?></textarea>
                                    </td>
                                </tr>
                                <?php echo $FormSeparator; ?>
                            <?php } ?>
                            <tr>
                                <td colspan="2" align="center">
                                    <br />
                                    <input type="submit" name="modifier" value="Enregistrer" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';" />
                                </td>
                            </tr>
                       </table>
                    </form>
                    <?php WriteBoxData2End(); ?>
                </td>
            </tr>
        </table>
<?php
    }
}

include "inc/bas.php";
?>