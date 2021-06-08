<?

include "inc/haut.php";

$query = "SELECT * FROM t03_poste";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

$i = 0;

$postes = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
while ($data = mysql_fetch_array($postes))
{
    $i++;

    if ($data["id_poste_modele_fk"]) {
        $query = "SELECT * FROM type_poste_avec_ecran WHERE id_type_poste_fk = (SELECT id_type_poste_fk FROM ".$TblPosteModel . " WHERE id_poste_modele = " . $data["id_poste_modele_fk"] . ")";
        $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
        $typePosteAvecEcran = mysql_fetch_array($result);
    } else {
        $typePosteAvecEcran = null;
    }

    $query = "SELECT * FROM ".$TblUser." INNER JOIN ".$TblPosteUser." ON id_utilisateur_fk = id_utilisateur AND id_poste_fk = ".$data["id_poste"]." ORDER BY nom";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    $utilisateursDuPoste = mysql_fetch_array($result);

    $query = "SELECT * FROM ".$TblEcran." INNER JOIN ".$TblPosteEcran." ON id_ecran_fk = id_ecran AND id_poste_fk = ".$data["id_poste"]." LEFT JOIN ".$TblListe." ON id_liste = id_marque_ecran_fk ORDER BY libelle, modele_ecran";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    $ecrans = mysql_fetch_array($result);

    $query = "SELECT libelle, nom_logiciel, id_type_licence_fk, nb_licence_poste, id_client_logiciel, date_achat, num_serie FROM ".$TblCLTLogiciel." RIGHT JOIN ".$TblPosteLogiciel." ON id_client_logiciel_fk = id_client_logiciel AND id_poste_fk = ".$data["id_poste"]." LEFT JOIN ".$TblLogiciel." ON id_logiciel = id_logiciel_fk LEFT JOIN ".$TblListe." ON id_liste = id_editeur_fk ".$SQL_WhereClient." ORDER BY libelle";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    $logicielsInstalles = mysql_fetch_array($result);

    $query = "SELECT * FROM ".$TblPosteProto." WHERE id_poste_fk = ".$data["id_poste"]." ORDER BY nom_ordinateur";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    $protocolesReseau = mysql_fetch_array($result);

    if ($data["nom_poste"] &&
        $data["id_poste_modele_fk"] &&
        $data["id_site_fk"] &&
        $data["id_service_fk"] &&
        $data["num_serie"] &&
        $data["date_achat"] &&
        $data["duree_garantie"] &&
        $data["id_processeur_fk"] &&
        $data["taille_disque_dur"] &&
        $data["taille_memoire"] &&
        $data["id_type_memoire_fk"] &&
        $data["id_os_fk"] &&
        $utilisateursDuPoste &&
        (($typePosteAvecEcran && $ecrans) || !$typePosteAvecEcran) &&
        $logicielsInstalles &&
        ($protocolesReseau && ($protocolesReseau['nom_ordinateur'] && $protocolesReseau['domaine'] && ($protocolesReseau['dhcp'] != 0 || $protocolesReseau['adresse_ip'] !='...')))
    ) {
        $ficheComplete = 1;
    } else {
        $ficheComplete = 0;
    }


    $query = 	"UPDATE t03_poste SET fiche_complete = '".$ficheComplete."' WHERE id_poste = ".$data["id_poste"];
    mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

}

include "inc/bas.php";

?>

