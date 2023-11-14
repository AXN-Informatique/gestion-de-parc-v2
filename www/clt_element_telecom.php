<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Éléments télécom", "img_titre_service.gif");

$id_element_telecom = $_GET["id_element_telecom"];

// validation du formulaire
if ($_POST["libelle_element"] != "")
{
    // mise à jour
    if ( $id_element_telecom != "")
    {
        $query = 	"UPDATE ".$TblElementsTelecom." SET libelle_element = '".$_POST["libelle_element"]."', element_telecom_actif = '".$_POST["element_telecom_actif"]."'".
            " WHERE id_element_telecom = ".$id_element_telecom;
        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        $RedirectFile = $FileName;
    }
    // /mise à jour

    // ajout
    else
    {
        $query = 	"INSERT INTO ".$TblElementsTelecom." (libelle_element, id_client_fk)
					 VALUES('".$_POST["libelle_element"]."', ".$Log_id_client.")";
        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        $id_element_telecom = mysql_insert_id();

        $RedirectFile = $FileName."id_element_telecom=".$id_element_telecom;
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

if ( $id_element_telecom != "")
{
    $query = "SELECT * FROM ".$TblElementsTelecom." WHERE id_element_telecom = ".$id_element_telecom;
    $result = mysql_query($query);
    if (mysql_num_rows($result) > 0)
    {
        $data = mysql_fetch_array($result);
        $id_element_telecom 	= $data["id_element_telecom"];
        $libelle_element 	= $data["libelle_element"];
        $element_telecom_actif          = $data["element_telecom_actif"];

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
            WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'un élément télécom", "", "ico_new.gif", "Nouveau élément télécom", "self.location.href='".$ShortFileName."'");
            ?>
            <form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
                <table width="100%" border="0" cellspacing="02" cellpadding="0">
                    <tr>
                        <td class="TDFormTitre">Nom de l'élément télécom</td>
                        <td class="TDFormData"><input type="text" name="libelle_element" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$libelle_element;?>" size="53" maxlength="50"></td>
                    </tr><tr>
                        <td class="TDFormTitre" valign="top">Actif</td>
                        <td class="TDFormData"><input type="checkbox" name="element_telecom_actif" value="1"<? if($element_telecom_actif == "1") { ?> checked<? } ?> <?=$Disabled;?> ></td>
                    </tr>
                </table>
                <?
                if ($ReadOnly == "") { WriteBTNForm(true, $ShortFileName); }
                ?>
            </form>
            <?
            WriteBoxData2End();
            ?>
            <br>
            <table width="100%" border="0" cellspacing="01" cellpadding="0">
                <tr class="TDDataListTitre">
                    <td nowrap>Nom élément télécom</td>
                    <td nowrap align="center">Actif</td>
                    <!-- <td nowrap align="center">Modif.</td> -->
                </tr>
                <?
                $query = "SELECT * FROM ".$TblElementsTelecom.$SQL_WhereClient." ORDER BY libelle_element";
                $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
                while ($data = mysql_fetch_array($result))
                {
                    if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
                    if ($_GET['id_element_telecom'] == $data["id_element_telecom"]){$Class = "TDDataListOver";}
                    if (is_null($data["element_telecom_actif"]) || $data["element_telecom_actif"] == 0) { $ImgActif = "&nbsp;"; }
                    else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
                    ?>
                    <tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_element_telecom=<?= $data["id_element_telecom"]; ?>'">
                        <td nowrap><?= $data["libelle_element"]; ?></td>
                        <td nowrap align="center"><?= $ImgActif; ?></td>
                        <!-- <td nowrap align="center"><img src="img/ico_modif.gif" alt="Modifier" class="imgClick" onclick="self.location.href='<?=$ShortFileName;?>?id_element_telecom=<?= $data["id_element_telecom"]; ?>'"></td> -->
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
        if (frm.libelle_element.value == "")
        {
            alert("Merci de saisir le nom de l'élément télécom");
            return false;
        }
    }
    //-->
</SCRIPT>

<? include "inc/bas.php"; ?>

