<?
$CST_PageTitle = "Extranet de Gestion de Parc";
include "inc/haut.php";

$OrderBy = $_POST["OrderBy"];

WriteTitrePage("Liste des postes", "img_titre_poste.gif");

$id_utilisateur     = $_POST["id_utilisateur"];
$id_service         = $_POST["id_service"];
$id_imprimante      = $_POST["id_imprimante"];
$id_client_logiciel = $_POST["id_client_logiciel"];
$id_processeur      = $_POST["id_processeur"];
$id_os_fk           = $_POST["id_os_fk"];
$poste_actif        = $_POST["chx_poste_actif"];
$poste_immo         = $_POST["chx_poste_immobilise"];
$id_site            = $_POST["id_site"];

if($id_utilisateur      != "") { $JOIN = " LEFT JOIN ".$TblPosteUser." ON id_utilisateur_fk = ".$id_utilisateur; $AND = " AND id_poste = ".$TblPosteUser.".id_poste_fk"; }
if($id_imprimante       != "") { $JOIN = $JOIN." LEFT JOIN ".$TblPosteImprim." ON ".$TblPosteImprim.".id_imprimante_fk = ".$id_imprimante; $AND = $AND." AND id_poste = ".$TblPosteImprim.".id_poste_fk"; }
if($id_client_logiciel  != "") { $JOIN = $JOIN." LEFT JOIN ".$TblPosteLogiciel." ON id_client_logiciel_fk = ".$id_client_logiciel; $AND = $AND." AND id_poste = ".$TblPosteLogiciel.".id_poste_fk"; }
if($poste_immo          != 1 && $poste_immo != "")  {
    //$JOIN     .= " LEFT JOIN ".$tblimmo." ON (id_element_fk = ".$TblPoste.".id_poste AND id_type_element_fk = ".TYPE_IMMO_POSTE.")";
    //if ($poste_immo == 1){$present = "IS NOT NULL";}
    //if ($poste_immo == 0){$present = "IS NULL";}
    //$AND  .= " AND id_element_fk ".$present;
    //if ($poste_immo == 1){$present = " IN ";}
    //if ($poste_immo == 0){$present = " NOT IN ";}
    //$AND  .= " AND id_poste ".$present." (SELECT id_element_fk FROM ".$tblimmo."
    //                   WHERE id_type_element_fk =".TYPE_IMMO_POSTE."
    //                      AND immobilise <>0)";
    if ($poste_immo == 2){$present = " IN ";}
    if ($poste_immo == 3){$present = " NOT IN ";}
    // liste des postes immobilisés -------------------------------------------------------------
        $query = "SELECT id_element_fk FROM ".$tblimmo."
                    WHERE id_type_element_fk =".TYPE_IMMO_POSTE."
                        AND immobilise <>0";
        $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        $lst_immo = "";
        while ($data = mysql_fetch_array($result)){
            $lst_immo .= $data["id_element_fk"].", ";
        }
        if ($lst_immo == ""){
            $lst_immo = "(0)";
        }else{
            $lst_immo = " (".substr($lst_immo,0,strlen($lst_immo)-2).")";
        }
    // lst_immo contient la liste des numéros de postes immobilités
    $AND    .= " AND id_poste ".$present.$lst_immo;
}

if($id_site         != "") { $AND .= " AND ".$TblPoste.".id_site_fk = ".$id_site;}
if($id_service      != "") { $AND = $AND." AND ".$TblPoste.".id_service_fk = ".$id_service;}
if($id_processeur   != "") { $AND = $AND." AND id_processeur_fk = ".$id_processeur;}
if($id_os_fk        != "") { $AND = $AND." AND id_os_fk = ".$id_os_fk;}
if($poste_actif     != 1 && $poste_actif !="")  {
    if ($poste_actif == 2){$id_actif = 1;}else{$id_actif = 0;}
    $AND = $AND." AND poste_actif = ".$id_actif;
}

// Bloc de recherche ---------------------------------------------------------------------------------------

////////////////////////////  Paramétrage de la requete filtre /////////////////////////////////////////////
if ($OrderBy == "") {$OrderBy = "nom_poste"; }
/*
$requete_filtre =   "SELECT DISTINCT id_poste, nom_poste, poste_actif, modele_poste, TblMarque.libelle AS marque,
                    TblType.libelle AS type, nom_service, num_serie , frequence_processeur, id_service_fk, 
                    taille_disque_dur, taille_memoire, id_os_fk
                    FROM ".$TblPoste."
                    LEFT JOIN ".$TblPosteModel."
                    ON id_poste_modele = id_poste_modele_fk
                    LEFT JOIN ".$TblListe." TblMarque
                    ON TblMarque.id_liste = id_marque_fk
                    LEFT JOIN ".$TblListe." TblType
                    ON TblType.id_liste = id_type_poste_fk
                    LEFT JOIN ".$TblService."
                    ON id_service = id_service_fk
                    ".$JOIN."
                    WHERE ".$TblPoste.".id_client_fk = ".$Log_id_client."
                    ".$AND."
                    ORDER BY poste_actif DESC, ".$OrderBy;
*/
$requete_filtre =   "SELECT id_poste, nom_poste, poste_actif, modele_poste, TblMarque.libelle AS marque,
                    TblType.libelle AS type, nom_service, num_serie , details, frequence_processeur, ".$TblPoste.".id_service_fk, 
                    taille_disque_dur, taille_memoire, id_os_fk, date_achat, id_processeur_fk, duree_garantie, id_site_fk,  
                    count(id_demande_tache) as nb_demande
                    FROM ".$TblPoste."
                    LEFT JOIN ".$TblPosteModel."
                    ON id_poste_modele = id_poste_modele_fk
                    LEFT JOIN ".$TblListe." TblMarque
                    ON TblMarque.id_liste = id_marque_fk
                    LEFT JOIN ".$TblListe." TblType
                    ON TblType.id_liste = id_type_poste_fk
                    LEFT JOIN ".$TblService."
                    ON id_service = ".$TblPoste.".id_service_fk
                    LEFT JOIN ".$TblDemandeInter."
                    ON ".$TblDemandeInter.".id_poste_fk = id_poste
                    ".$JOIN."
                    WHERE ".$TblPoste.".id_client_fk = ".$Log_id_client."
                    ".$AND."
                    GROUP BY 
                        id_poste, nom_poste, poste_actif, modele_poste, TblMarque.libelle,
                        TblType.libelle, nom_service, num_serie , frequence_processeur, ".$TblPoste.".id_service_fk, 
                        taille_disque_dur, taille_memoire, id_os_fk, date_achat, id_processeur_fk, duree_garantie, id_site_fk
                    ORDER BY poste_actif DESC, ".$OrderBy;
////////////////////////////  Paramétrage de la requete filtre /////////////////////////////////////////////
?>
<!-- Formulaire pour basculer les POST sur l'extraction CSV -->
<form action="clt_poste_extraction_csv.php" method="post" name="frm_excel" target="_blank">
    <input type="hidden" name="query" value="<?php echo $requete_filtre;?>">
</form>
<!-- Formulaire pour basculer les POST sur l'extraction CSV -->
                        
<form action="" method="post" name="frm" id="frm">
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
    <tr>
        <td>
<?
            WriteBoxData2Begin("bloc_Search", "Recherche de postes", "", "ico_search.gif", "", "");
?>
            <table id="bloc_Search" name="bloc_Search" width="100%" border="0" cellspacing="02" cellpadding="0" bgcolor="#FFF6E4">
                <tr>
                    <td valign="top">
                        <table width="100%" border="0" cellspacing="2" cellpadding="0" bgcolor="#FFF6E4">
                            <tr>
<!-- RECHERCHE : utilisateur --------------------------------------------------------------------->
                                <td class="TDFormTitre">Utilisateur</td>
                                <td class="TDFormData">
                                    <select name ="id_utilisateur">
                                    <option value="">&nbsp;</option>
<?
$query = "SELECT * FROM ".$TblUser.$SQL_WhereClient." and t02_actif = '1' ORDER BY nom, prenom";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
    if ($data["id_utilisateur"] == $id_utilisateur) { $Selected = " selected"; } else { $Selected = ""; }
?>
                                    <option value="<?= $data["id_utilisateur"]; ?>"<?=$Selected;?>><?= $data["nom"]." ".$data["prenom"];?></option>
<?
}
?>
                                    </select>
                                </td>
                            </tr><tr>
<!-- RECHERCHE : imprimante ---------------------------------------------------------------------->
                                <td class="TDFormTitre">Imprimante</td>
                                <td class="TDFormData">
                                    <select name="id_imprimante">
                                    <option value="">&nbsp;</option>
<?
$query = "SELECT * FROM ".$TblCLTImprim." LEFT JOIN t11_imprimante_modele ON id_imprimante_modele_fk = id_imprimante_modele".$SQL_WhereClient." AND t10_actif ='1' ORDER BY nom_imprimante";
//$query = "SELECT * FROM ".$TblCLTImprim.$SQL_WhereClient." AND t10_actif ='1' ORDER BY nom_imprimante";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
   // if ($data["id_imprimante_modele_fk"] != "" && !is_null($data["id_imprimante_modele_fk"])) { $Modele = GetUnicData($TblImprimModel, "id_imprimante_modele = ".$data["id_imprimante_modele_fk"], "modele_imprimante"); }
    if ($data["modele_imprimante"] != ""){
        $Modele = $data["modele_imprimante"]; 
    }else{
        $Modele = "-";
    }
    if ($data["id_imprimante"] == $id_imprimante) { $Selected = " selected"; } else { $Selected = ""; }
?>
                                    <option value="<?= $data["id_imprimante"]; ?>"<?=$Selected;?>><?= $data["nom_imprimante"]." - ".$Modele; ?></option>
<?
}
?>
                                    </select>
                                </td>
                            </tr><tr>
<!-- RECHERCHE : processeur ---------------------------------------------------------------------->
                                <td class="TDFormTitre">Processeur</td>
                                <td class="TDFormData">
                                    <select name="id_processeur"">
                                    <option value="">&nbsp;</option>
<?
$query = "SELECT DISTINCT nom_processeur, id_processeur FROM ".$TblProcesseur." INNER JOIN ".$TblPoste." ON id_processeur = id_processeur_fk ".$SQL_WhereClient." ORDER BY nom_processeur";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
    if ($data["id_processeur"] == $id_processeur) { $Selected = " selected"; } else { $Selected = ""; }
?>
                                    <option value="<?= $data["id_processeur"]; ?>"<?=$Selected;?>><?= $data["nom_processeur"]; ?></option>
<?
}
?>
                                    </select>
                                </td>
                            </tr><tr>
<!-- RECHERCHE : poste actif --------------------------------------------------------------------->
                                <td class="TDFormTitre" valign="top">Poste actif</td>
                                <td class="TDFormData">
                                    <select name="chx_poste_actif">
                                        <option value=1 <?php if ($poste_actif == 1 || $poste_actif == ""){echo "selected";}?>>actif/inactif</option>
                                        <option value=2 <?php if ($poste_actif == 2){echo "selected";}?>>actif</option>
                                        <option value=3 <?php if ($poste_actif == 3){echo "selected";}?>>inactif</option>
                                    </select>
                                </td>
                            </tr><tr>
<!-- RECHERCHE : poste immo ---------------------------------------------------------------------->
                                <td class="TDFormTitre" valign="top">Poste immobilisé</td>
                                <td class="TDFormData">                             
                                    <select name="chx_poste_immobilise">
                                        <option value=1 <?php if ($poste_immo == 1 || $poste_immo == ""){echo "selected";}?>>immo./non immobilisé</option>
                                        <option value=2 <?php if ($poste_immo == 2){echo "selected";}?>>immobilisé</option>
                                        <option value=3 <?php if ($poste_immo == 3){echo "selected";}?>>non immobilisé</option>
                                    </select>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <!-- changement de colonne -->
                    <td valign="top">
                        <table width="100%" border="0" cellspacing="2" cellpadding="0">
                            <tr>
<!-- RECHERCHE : service ------------------------------------------------------------------------->
                                <td class="TDFormTitre">Service</td>
                                <td class="TDFormData">
                                    <select name="id_service">
                                    <option value="">&nbsp;</option>
<?
$query = "SELECT * FROM ".$TblService.$SQL_WhereClient." AND t12_actif ORDER BY nom_service";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
    if ($data["id_service"] == $id_service) { $Selected = " selected"; } else { $Selected = ""; }
?>
                                    <option value="<?= $data["id_service"]; ?>"<?=$Selected;?>><?= $data["nom_service"]; ?></option>
<?
}
?>
                                    </select>
                                </td>
                            </tr><tr>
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
    if ($data["id_site"] == $id_site) { $Selected = " selected"; } else { $Selected = ""; }
?>
                                    <option value="<?= $data["id_site"]; ?>"<?=$Selected;?>><?= $data["nom_site"]; ?></option>
<?
}
?>
                                    </select>
                                </td>
                            </tr><tr>
<!-- RECHERCHE : logiciel ------------------------------------------------------------------------>
                                <td class="TDFormTitre">Logiciel</td>
                                <td class="TDFormData">
                                    <select name="id_client_logiciel">
                                    <option value="">&nbsp;</option>
<?
$query = "SELECT * FROM ".$TblCLTLogiciel. " LEFT JOIN ".$TblLogiciel." ON id_logiciel = id_logiciel_fk WHERE id_client_fk = ".$Log_id_client." ORDER BY nom_logiciel";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
    if (!is_null($data["id_type_licence_fk"])) { $Licence  = "(".GetUnicData($TblListe, "id_liste = ".$data["id_type_licence_fk"], "libelle").")"; } else { $Licence = ""; }
    if ($data["id_client_logiciel"] == $id_client_logiciel) { $Selected = " selected"; } else { $Selected = ""; }
?>
                                    <option value="<?= $data["id_client_logiciel"]; ?>"<?=$Selected;?>><?= $data["nom_logiciel"]. " ".$Licence; ?></option>
<?
}
?>
                                    </select>
                                </td>
                            </tr><tr>
<!-- RECHERCHE : système ------------------------------------------------------------------------->
                                <td class="TDFormTitre">Système</td>
                                <td class="TDFormData">
                                    <select name="id_os_fk">
                                    <option value="">&nbsp;</option>
<?
$query = "SELECT DISTINCT libelle, id_os_fk FROM ".$TblListe." INNER JOIN ".$TblPoste." ON id_liste = id_os_fk ".$SQL_WhereClient." AND famille = 'os' ORDER BY ordre, libelle";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($result))
{
    if ($data["id_os_fk"] == $id_os_fk) { $Selected = " selected"; } else { $Selected = ""; }
?>
                                    <option value="<?= $data["id_os_fk"]; ?>"<?=$Selected;?>><?= $data["libelle"]; ?></option>
<?
}
?>
                                    </select>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr><tr>
<!-- BOUTONS ------------------------------------------------------------------------------------->
                    <td colspan="2" align="center">
                        <input type="submit" name="valider" value=" Rechercher" class="BTNValidOff" onMouseOver="this.className='BTNValidOver';" onMouseOut="this.className='BTNValidOff';">
                        <input type="reset" name="reset" value="     Réinitialiser" class="BTNModifOff" onMouseOver="this.className='BTNModifOver';" onMouseOut="this.className='BTNModifOff';" onclick="self.location.href='<?=$ShortFileName;;?>'">
                    </td>
                </tr>
            </table>
<?
            WriteBoxData2End();
?>
        </td>
    </tr>
</table>
<br>
<?
// /Bloc de recherche ---------------------------------------------------------------------------------------
?>
<table width="95%" align="center" border="0" cellspacing="0" cellpadding="0">
    <tr>
    <?if ($ReadOnly == ""){?>
        <td align="right" style="padding-bottom:4px;">
            <input type="button" name="new" value="Nouveau" class="BTNNewOff" onMouseOver="this.className='BTNNewOver';" onMouseOut="this.className='BTNNewOff';" onclick="self.location.href='clt_poste_frm.php'">
        </td>
    </tr>
    <?}?>
    <tr>
        <td>
            <table width="100%" border="0" cellspacing="01" cellpadding="0">
<?
$query = $requete_filtre;
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
$NbrEnregistrement = mysql_num_rows($result);
if ($NbrEnregistrement > 1) {$s = "s";} else {$s = "";}

?>
                <tr class="TDDataListTitre">
                    <td colspan="5" nowrap align="left">&nbsp;<?= $NbrEnregistrement;?> enregistrement<?= $s;?></td>
                    <td colspan="2" align="right"><?if ($Log_ClientADM != 0 || $LogProfil == "ADM"){?><span onclick="frm_excel.submit();" style="cursor:hand;cursor:pointer;"><img src="img/ext_xls.gif" border="0" align="absmiddle">&nbsp;Export CSV<?}?></span>
                    </td>
                </tr>
<?
if($NbrEnregistrement == 0)
{
?>
                <tr class="TDDataList1">
                    <td colspan="7" nowrap align="center">Aucun poste ne correspond à la recherche</td>
                </tr>
<?



}
else
{
?>
                <tr class="TDDataListTitre">
                    <td nowrap>
                        <INPUT type="hidden" id="OrderBy" name="OrderBy" value="">
                        <? SetOrderBy($ShortFileName."?", "nom_poste", "Nom du poste")?>
                    </td>
                    <td nowrap><? SetOrderBy($ShortFileName."?", "marque", "Modèle")?></td>
                    <td nowrap><? SetOrderBy($ShortFileName."?", "type", "Type")?></td>
                    <td nowrap><? SetOrderBy($ShortFileName."?", "nom_service", "Service")?></td>
                    <td nowrap><? SetOrderBy($ShortFileName."?", "nb_demande", "Nb tâches")?></td>
                    <td nowrap align="center">Interventions</td>
                    <td nowrap align="center">Actif</td>
                </tr>
<?
while ($data = mysql_fetch_array($result)){
    $Modele = $data["marque"]." ".$data["modele_poste"];
    $NbTaches = GetRecordCount($TblDemandeInter, "id_poste_fk = ".$data["id_poste"]);
    if ($Class == "TDDataList1") { $Class = "TDDataList2"; } else { $Class = "TDDataList1"; }
    if (is_null($data["poste_actif"]) || $data["poste_actif"] == 0) { $ImgActif = "&nbsp;"; $Class = "TDDataListInactif"; }
    else { $ImgActif = "<img src=\"img/ico_checkbox_titre.gif\" alt=\"Actif\">"; }
?>
                <tr class="<?=$Class;?>" onMouseOver="this.className='TDDataListOver'" onMouseOut="this.className='<?=$Class;?>'" style="cursor:hand" onclick="self.location.href='clt_poste_frm.php?id_poste=<?= $data["id_poste"];?>'">
                    <td nowrap><?= $data["nom_poste"]; ?></td>
                    <td nowrap><?= $Modele; ?></td>
                    <td nowrap><?= $data["type"]; ?></td>
                    <td nowrap><?= $data["nom_service"]; ?></td>
                    <td nowrap align="right"><?= $NbTaches; ?></td>
                    <td nowrap align="center"><?if ($ImgActif != "&nbsp;") {?><a href="clt_tache.php?id_poste=<?=$data["id_poste"]?>">Demande</a><?; } ?></td>
                    <td nowrap align="center"><?= $ImgActif; ?></td>
                </tr>
<?
}
}
?>
            </table>

        </td>
    </tr>
</table>
<br>
</form>
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
function CheckForm()
{
    if (frm.nom_service.value == "")
    {
        alert("Merci de saisir le nom du service");
        return false;
    }
}
//-->
</SCRIPT>

<? include "inc/bas.php"; ?>

