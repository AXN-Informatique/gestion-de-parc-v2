<?php

// si fiche intervention
if (FILE_NAME == "clt_tache.php" && $_GET['id_demande_tache']) {

    if ('ADM' != $LogProfil) {
        $id_client_recherche = GetUnicData(
            $TblDemandeInter,
            "id_demande_tache = " . $_GET['id_demande_tache'],
            "id_client_fk"
        );

    } else {
        // connecte le bon client en fonction de la tâche issue du GET
        include('connect_if_bad_client_logged_for_intervention.php');
    }

// si fiche poste
} elseif (FILE_NAME == "clt_poste_frm.php") {

    if ('ADM' != $LogProfil) {
        $id_client_recherche = GetUnicData(
            $TblPoste,
            "id_poste = " . $_GET['id_poste'],
            "id_client_fk"
        );
    }

}

if (isset($id_client_recherche)) {
    if ($_SESSION['Log_id_client'] != $id_client_recherche) {
        redirect();
    }
}