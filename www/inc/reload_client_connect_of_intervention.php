<?php

if( 'ADM' == $LogProfil) {
    $querystrings = ($_SERVER["QUERY_STRING"]) ? "?" . $_SERVER["QUERY_STRING"] : "";

    $id_client_recherche = GetUnicData(
        $TblDemandeInter,
        "id_demande_tache = " . $_GET['id_demande_tache'],
        "id_client_fk"
    );

    if ($_SESSION['Log_id_client'] != $id_client_recherche) {

        $Log_client = GetUnicData(TblClient, "id_client = " . $id_client_recherche, "raison_sociale");

        unset($_SESSION["Log_client"], $_SESSION["Log_id_client"], $_SESSION["Log_ClientComplexe"]);

        $_SESSION["Log_client"] = $Log_client;

        $_SESSION["Log_id_client"] = $id_client_recherche;

        $_SESSION["Log_ClientComplexe"] = GetUnicData(
            TblClient,
            "id_client = " . $id_client_recherche,
            "client_complexe"
        );

        redirect("location:".$ShortFileName . $querystrings);
    }
}

?>