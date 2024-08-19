<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

WriteTitrePage("Imprimantes", "img_titre_modele_imprimante.gif");

$id_imprimante = $_GET["id_imprimante"];

// validation du formulaire
if ($_POST["nom_imprimante"] != ""){
    if ($_POST["id_imprimante_modele_fk"] == "") { $id_imprimante_modele_fk = "NULL"; } else { $id_imprimante_modele_fk = $_POST["id_imprimante_modele_fk"]; }
    if ($_POST["id_site"] == "") { $id_site = "NULL"; } else { $id_site = $_POST["id_site"]; }
    // mise à jour
    if ( $id_imprimante != "")
    {
        $query =    "UPDATE ".$TblCLTImprim." 
            SET 
                nom_imprimante = '".$_POST["nom_imprimante"]."'
                , t10_actif = '".$_POST["t10_actif"]."'
                , num_serie = '".$_POST["num_serie"]."'
                , id_site_fk = ".$id_site."
                , id_imprimante_modele_fk = ".$id_imprimante_modele_fk."
                , chemin_reseau = '".$_POST["chemin_reseau"]."'
                , commentaires = '".encrypt($_POST["commentaires"])."'".
            " WHERE id_imprimante = ".$id_imprimante;
        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        
        $RedirectFile = $FileName;
    }
    // /mise à jour
    
    // ajout
    else
    {
        $query =    "INSERT INTO ".$TblCLTImprim." (id_client_fk, id_site_fk, nom_imprimante, id_imprimante_modele_fk, chemin_reseau, num_serie, commentaires)
                     VALUES(".$Log_id_client.", ".$id_site.", '".$_POST["nom_imprimante"]."', ".$id_imprimante_modele_fk.", '".$_POST["chemin_reseau"]."', '".$_POST["num_serie"]."', '".encrypt($_POST["commentaires"])."')";
        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        $id_imprimante = mysql_insert_id();
        
        $RedirectFile = $FileName."id_imprimante=".$id_imprimante;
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

if ( $id_imprimante != "")
{
    $query = "SELECT * FROM ".$TblCLTImprim." WHERE id_imprimante = ".$id_imprimante;
    $result = mysql_query($query);
    if (mysql_num_rows($result) > 0)
    {
        $data = mysql_fetch_array($result);
        $id_imprimante              = $data["id_imprimante"];
        $nom_imprimante             = $data["nom_imprimante"];
        $id_imprimante_modele_fk    = $data["id_imprimante_modele_fk"];
        $num_serie                  = $data["num_serie"];
        $id_site                    = $data["id_site_fk"];
        $chemin_reseau              = $data["chemin_reseau"];
        $commentaires               = $data["commentaires"] ? decrypt($data["commentaires"]) : '';
        $t10_actif                  = $data["t10_actif"];
        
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
        WriteBoxData2Begin("", "&nbsp;".$SousTitreRub." d'une imprimante", "", "ico_new.gif", "Nouvelle imprimante", "self.location.href='".$ShortFileName."'");
?>
        <form action="<?= $FileName ?>" method="post" name="frm" onsubmit="return CheckForm()">
        <table width="100%" border="0" cellspacing="02" cellpadding="0">
            <tr>
                <td class="TDFormTitre">Nom imprimante</td>
                <td class="TDFormData"><input type="text" name="nom_imprimante" onchange="change_valeur(this.value,'libelle_comptable');" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$nom_imprimante;?>" size="53" maxlength="50"></td>
            </tr><tr>
                <td class="TDFormTitre">Modèle</td>
                <td class="TDFormData">
                    <select name="id_imprimante_modele_fk" class="<?=$ClassForm;?>" <?=$Disabled;?>>
                        <option value="">Aucun</option>
<?
$query = "SELECT * FROM ".$TblImprimModel." ORDER BY id_marque_imprimante_fk, modele_imprimante";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
    if (!is_null($data["id_marque_imprimante_fk"])) { $Marque = GetUnicData($TblListe, "id_liste = ".$data["id_marque_imprimante_fk"], "libelle");  } else { $Marque = ""; }
    if ($data["id_imprimante_modele"] == $id_imprimante_modele_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
                    <option value="<?= $data["id_imprimante_modele"]; ?>"<?=$Selected;?>><?= $Marque." ".$data["modele_imprimante"]; ?></option>
<?
}
?>
                    </select><?=WriteIcoPopAddToCommon("modele_imprimante_pop.php", 400, 220);?>
                </td>
            </tr>
            <tr>
                <td class="TDFormTitre">N° série</td>
                <td class="TDFormData"><input type="text" name="num_serie" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$num_serie;?>" size="53"></td>
            </tr>
            <tr>
<!-- RECHERCHE : site ---------------------------------------------------------------------------->
            <td class="TDFormTitre">Site</td>
            <td class="TDFormData">
                <select name="id_site">
                <option value="">&nbsp;</option>
<?
                $query = "SELECT * FROM ".$TblSite.$SQL_WhereClient." AND site_actif ORDER BY nom_site";
                $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
                while ($data = mysql_fetch_array($result))
                {
                    if ($data["id_site"] == $id_site) { $Selected = " selected=\"selected\""; } else { $Selected = ""; }
?>
                <option value="<?= $data["id_site"]; ?>"<?=$Selected;?>><?= $data["nom_site"]; ?></option>
<?
                }
?>
                </select>
            </td>
            </tr>
            <tr>
                <td class="TDFormTitre">Chemin réseau</td>
                <td class="TDFormData"><input type="text" name="chemin_reseau" class="<?=$ClassForm;?>" <?=$ReadOnly;?> value="<?=$chemin_reseau;?>" maxlength="50"></td>
            </tr>
            <?php if ($LogProfil == "ADM"){ ?>
                <tr>
                    <td class="TDFormTitre">Commentaires AXN <img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"></td>
                    <td class="TDFormData" nowrap>
                        <textarea cols="60" rows="8" id="commentaires"  name="commentaires" data-hide <?=$ReadOnly;?> class="<?=$ClassForm;?>"><?=$commentaires;?></textarea><br>
                    </td>
                </tr>
            <?php } ?>
            <tr>
                <td class="TDFormTitre" valign="top">Actif</td>
                <td class="TDFormData"><input type="checkbox" name="t10_actif" value="1"<? if($t10_actif == "1") { ?> checked<? } ?> <?=$Disabled;?> ></td>
            </tr>
        </table>
        <? if ($id_imprimante) { include 'partials/forms/afficher_cacher_button.php'; } ?>
<?
        if ($ReadOnly == "") { WriteBTNForm(true, $ShortFileName); }
?>
        </form>

<?
// Postes sur lesquels l'imprimante est installée
?>
        <table border="0" width="95%" cellspacing="02" cellpadding="02" align="center">
            <tr>
                <td valign="top">
<?
    if ($id_imprimante != "" || !is_null($id_imprimante)){
        WriteBoxData2Begin("TR_poste", "&nbsp;Postes sur lesquels cette imprimante est installée", "", "", "", "");
?>
                    <table width="100%" border="0" cellspacing="01" cellpadding="01" id="TR_poste">
<?
        $query = "SELECT * FROM ".$TblPosteImprim." LEFT JOIN ".$TblPoste." ON id_poste_fk = id_poste LEFT JOIN ".$TblPosteModel." ON id_poste_modele = id_poste_modele_fk LEFT JOIN ".$TblListe." ON id_liste = id_marque_fk ".$SQL_WhereClient." AND id_imprimante_fk = '".$id_imprimante."' ORDER BY libelle";
        $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        
        while ($data = mysql_fetch_array($result))
        {
        if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
                        <tr class="<?=$Class;?>">
                            <td nowrap><?= $data["nom_poste"]; ?></td>
                            <td nowrap><?= $data["modele_poste"]; ?></td>
                            <td nowrap><?= $data["libelle"]; ?></td>
                        </tr>
<?
        }
?>
                    </table>
<?
        WriteBoxData2End();
    }
?>
                </td>
            </tr>
        </table>
<?
// /Postes sur lesquels l'imprimante est installée

// --------------------------------------------- LISTE DES TACHES --------------------------------------------- //
if ($id_imprimante != "")
{
?>
<table border="0" width="95%" cellspacing="02" cellpadding="02" align="center">
    <tr>
        <form action="<?= $FileName ?>" method="post" name="frmTaches" _onsubmit="return CheckFormTaches()">
        <td valign="top">
<?
            WriteBoxDataBegin("<img src=\"img/ico_tache.gif\" align=\"absmiddle\">&nbsp;Demandes d'intervention", "center");
?>
            <div align="center"><br>
            <input type="button" name="newTache" style="width:260px;" value="Nouvelle demande d'intervention" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='clt_tache.php?id_imprimante=<?=$id_imprimante;?>'">
            <br>&nbsp;</div>
<?
            WriteBoxData2Begin("TR_TachesNULL", "&nbsp;Liste des demandes d'intervention", "", "", "", "");
?>
            <table width="100%" border="0" cellspacing="01" cellpadding="01" id="TR_TachesNULL">
                <tr class="TDDataListTitre">
                    <td nowrap>N°</td>
                    <td nowrap>Demande</td>
                    <td nowrap>Description</td>
<?
if ($Log_ClientComplexe == 1)   // on est en mode Admin/User chez le client
{
?>
                    <td nowrap>Validée</td>
<?
}
?>
                    <!-- <td nowrap align="center">Modif.</td> -->
                </tr>
<?
    $query = "
        SELECT *
        FROM ".$TblDemandeInter."
        WHERE id_imprimante_fk = ".$id_imprimante."
        AND id_client_fk = ".$Log_id_client."
        AND (
            id_etat_fk NOT IN (".id_etat_termine.",".id_etat_abandon.",".id_annule_interne.")
            OR id_etat_fk IS NULL
        )
        ORDER BY id_demande_tache DESC
    ";

    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    while ($data = mysql_fetch_array($result))
    {
        if ($Log_ClientComplexe == 1)   // on est en mode Admin/User chez le client
        {
            if (is_null($data["validation_adm_client"]) || $data["validation_adm_client"] == 0) { $ImgColor = "&nbsp;"; }
            else { $ImgColor = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Demande validée\">"; }
        }
        
        if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
?>
                <tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer" onclick="self.location.href='clt_tache.php?id_imprimante=<?=$id_imprimante;?>&id_demande_tache=<?= $data["id_demande_tache"]; ?>'">
                    <td><?= $data["num_tache_client"]; ?></td>
                    <td nowrap><?= dateUStoFR($data["date_demande"]); ?></td>
                    <td><?= $data["description_tache"]; ?></td>
<?
    if ($Log_ClientComplexe == 1)   // on est en mode Admin/User chez le client
    {
?>
                    <td nowrap align="center"><?= $ImgColor; ?></td>
<?
    }
?>
                </tr>
<?
    }
?>
            </table>
<?
            WriteBoxData2End();
            WriteBoxData2Begin("TR_TachesNOTNULL", "&nbsp;Liste des interventions réalisées", "", "", "", "");
?>
            <table width="100%" border="0" cellspacing="01" cellpadding="01" id="TR_TachesNOTNULL">
                <tr class="TDDataListTitre">
                    <td nowrap>N°</td>
                    <td nowrap>Demande</td>
                    <td nowrap>Description</td>
                    <td nowrap>Intervenant</td>
                    <td nowrap>Réalisation</td>
                    <td nowrap>Temps</td>
                    <td nowrap>État</td>
                </tr>
<?
    $query = "
        SELECT *
        FROM ".$TblDemandeInter."
        WHERE id_imprimante_fk = ".$id_imprimante."
        AND id_client_fk = ".$Log_id_client."
        AND id_etat_fk = ".id_etat_termine."
        ORDER BY id_demande_tache DESC
    ";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    while ($data = mysql_fetch_array($result))
    {
        $Intervenant = "&nbsp;";

        $queryIntervention = "
            SELECT * 
            FROM ".$TblIntervention."
            WHERE id_demande_tache_fk = ".$data['id_demande_tache']."
        ";

        $result = mysql_query($queryIntervention) or ERROR(mysql_error()."<br><br>".$queryIntervention);
        $intervention = mysql_fetch_array($result);

        if (isset($intervention[0])) {
            $data["date_realisation"] = $intervention['date_realisation'];

            $queryIntervenants = "
                SELECT * 
                FROM ".$TblInterTache."
                WHERE id_intervention_fk = ".$intervention['id_intervention']."
            ";
            $result = mysql_query($queryIntervenants);
            $intervenants = mysql_fetch_array($result);

            if (isset($intervenants[0]))
            {
                $Intervenant  = GetUnicData($TblIntervenant, "id_intervenant = ".$intervenants[0]['id_intervenant_fk'], "nom");
                $Intervenant .= " ".GetUnicData($TblIntervenant, "id_intervenant = ".$intervenants[0]['id_intervenant_fk'], "prenom");
            }
        }

        if (!is_null($data["id_etat_fk"]))
        {
            $Etat  = GetUnicData($TblListe, "id_liste = ".$data["id_etat_fk"], "libelle");
        }

        $Class = "TDDataListTacheTerminee";
?>
                <tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'"  style="cursor:pointer;" onclick="self.location.href='clt_tache.php?id_imprimante=<?=$id_imprimante;?>&id_demande_tache=<?= $data["id_demande_tache"]; ?>'">
                    <td><?= $data["num_tache_client"]; ?></td>
                    <td nowrap><?= dateUStoFR($data["date_demande"]); ?></td>
                    <td><?= $data["description_tache"]; ?></td>
                    <td nowrap><?= $Intervenant; ?></td>
                    <td nowrap><?= dateUStoFR($data["date_realisation"]); ?></td>
                    <td><?= $data["temps_total"]; ?></td>
                    <td><?= $Etat; ?></td>
                </tr>
<?
    }
?>
            </table>
<?
            WriteBoxData2End();
            WriteBoxDataEnd();
?>
        </td>
    </tr>
</table>
<br>
<?
// --------------------------------------------- /LISTE DES TACHES --------------------------------------------- //
}

        WriteBoxData2End();
?>
            <br>
            <table width="100%" border="0" cellspacing="01" cellpadding="0">
                <tr class="TDDataListTitre">
                    <td nowrap>Nom Imprimante</td>
                    <td nowrap>Modèle</td>
                    <td nowrap>Chemin réseau</td>
                    <td nowrap align="center">Actif</td>
                    <td nowrap align="center">Interventions</td>
                </tr>
<?
$query = "SELECT * FROM ".$TblCLTImprim." LEFT JOIN t11_imprimante_modele ON id_imprimante_modele_fk = id_imprimante_modele".$SQL_WhereClient." ORDER BY t10_actif DESC, nom_imprimante ASC";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
    if ($data["modele_imprimante"] != ""){
        $Modele = $data["modele_imprimante"]; 
    }else{
        $Modele = "-";
    }
    if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
    if ($_GET['id_imprimante'] == $data["id_imprimante"]){$Class = "TDDataListOver";}
    if (is_null($data["t10_actif"]) || $data["t10_actif"] == 0) { $ImgActif = "&nbsp;"; $Class = "TDDataListInactif"; }
    else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
?>
                <tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:pointer;" onclick="self.location.href='<?=$ShortFileName;?>?id_imprimante=<?= $data["id_imprimante"]; ?>'">
                    <td nowrap><?= $data["nom_imprimante"]; ?></td>
                    <td nowrap><?= $Modele; ?></td>
                    <td nowrap><?= $data["chemin_reseau"]; ?></td>
                    <td nowrap align="center"><?= $ImgActif; ?></td>
                    <td nowrap align="center">
                        <?php 
                        if (is_null($data["t10_actif"]) || $data["t10_actif"] == 0){
                            echo "&nbsp;";
                        }else{
                        ?>
                            <a href="clt_tache.php?id_imprimante=<?=$data["id_imprimante"];?>">Demande</a>
                        <?php
                        } 
                        ?>
                    </td>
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
    if (frm.nom_imprimante.value == "")
    {
        alert("Merci de saisir le nom de l'imprimante");
        return false;
    }
}
//-->
</SCRIPT>
<script src="js/toggleVisibility.js"></script>


<? include "inc/bas.php"; ?>

