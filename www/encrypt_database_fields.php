<?php

/*
 * Ce script a pour but de tester l'Encrypter.
 *
 *  Pour l'utiliser veuillez commenter la ligne ci-dessous.
 */

$CST_PageTitle = "Encryption des données de la gestion de parc";
include "inc/haut.php";

$_SESSION['Id_Intervenant'];

$query = "SELECT DISTINCT id_poste, nom_poste, raison_sociale
FROM t03_poste
LEFT JOIN t03_05_poste_carte ON id_poste_fk = id_poste
LEFT JOIN t01_client ON id_client = t03_poste.id_client_fk
WHERE id_carte_fk = ".$id_carte." ORDER BY raison_sociale, nom_poste";
$result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

if ($LogProfil != 'ADM') {
    echo 'Permission refusée';
    exit();
}

$encrypteT03 = $encrypteT10 = $encrypteT15 = $encrypteT0108 = $encrypteT02 = $encrypteT01 = $encrypteT16 = $encrypteT98 = false;

//-------------------------------------------------
// t03_poste
//-------------------------------------------------
if ($encrypteT03) {
    $table = 't03_poste';
    $primaryKey = 'id_poste';

    $query = "SELECT ".$primaryKey.", password_bios, details FROM ".$table." WHERE password_bios != '' OR details != ''";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

    while ($data = mysql_fetch_array($result))
    {
        $query = "UPDATE ".$table." SET password_bios = '".encrypt($data['password_bios'])."', details = '".encrypt($data['details'])."' WHERE ".$primaryKey." = ".$data[$primaryKey];
        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    }
}

//-------------------------------------------------
// t10_imprimante
//-------------------------------------------------
if ($encrypteT10) {
    $table = 't10_imprimante';
    $primaryKey = 'id_imprimante';
    $column = 'commentaires';

    $query = "SELECT ".$primaryKey.", ".$column." FROM ".$table." WHERE ".$column." != ''";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

    while ($data = mysql_fetch_array($result))
    {
        $query = "UPDATE ".$table." SET ".$column." = '".encrypt($data[$column])."' WHERE ".$primaryKey." = ".$data[$primaryKey];
        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    }
}

//-------------------------------------------------
// t10_imprimante
//-------------------------------------------------
if ($encrypteT15) {
    $table = 't15_element_reseau';
    $primaryKey = 'id_element_reseau';
    $column = 'caracteristiques_element';

    $query = "SELECT ".$primaryKey.", ".$column." FROM ".$table." WHERE ".$column." != ''";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

    while ($data = mysql_fetch_array($result))
    {
        $query = "UPDATE ".$table." SET ".$column." = '".encrypt($data[$column])."' WHERE ".$primaryKey." = ".$data[$primaryKey];
        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    }
}

//-------------------------------------------------
// t01_08_client_logiciel
//-------------------------------------------------
if ($encrypteT0108) {
    $table = 't01_08_client_logiciel';
    $primaryKey = 'id_client_logiciel';
    $column = 'commentaires';

    $query = "SELECT ".$primaryKey.", ".$column." FROM ".$table." WHERE ".$column." != ''";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

    while ($data = mysql_fetch_array($result))
    {
        $query = "UPDATE ".$table." SET ".$column." = '".encrypt($data[$column])."' WHERE ".$primaryKey." = ".$data[$primaryKey];
        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    }
}

//-------------------------------------------------
// t02_utilisateur
//-------------------------------------------------
if ($encrypteT02) {
    $table = 't02_utilisateur';
    $primaryKey = 'id_utilisateur';

    $query = "
        SELECT 
            ".$primaryKey."
            , pass_utilisateur  
            , commentaire_utilisateur  
            , mot_de_passe  
            , mail_aliases  
            , mail_redirections  
            , commentaire_mail  
        FROM ".$table." 
        WHERE 
            pass_utilisateur != ''
            OR commentaire_utilisateur != ''
            OR mot_de_passe != ''
            OR mail_aliases != ''
            OR mail_redirections != ''
            OR commentaire_mail != ''
    ";

    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

    while ($data = mysql_fetch_array($result))
    {
        $query = "
            UPDATE ".$table." 
            SET 
                pass_utilisateur = '".encrypt($data['pass_utilisateur'])."'
                , commentaire_utilisateur = '".encrypt($data['commentaire_utilisateur'])."'
                , mot_de_passe = '".encrypt($data['mot_de_passe'])."'
                , mail_aliases = '".encrypt($data['mail_aliases'])."'
                , mail_redirections = '".encrypt($data['mail_redirections'])."'
                , commentaire_mail = '".encrypt($data['commentaire_mail'])."'
            WHERE ".$primaryKey." = ".$data[$primaryKey]
        ;

        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    }
}

//-------------------------------------------------
// t01_client
//-------------------------------------------------
if ($encrypteT01) {
    $table = 't01_client';
    $primaryKey = 'id_client';

    $query = "
        SELECT 
            ".$primaryKey."
            , app_password  
            , app_password_adm  
        FROM ".$table." 
        WHERE 
            app_password != ''
            OR app_password_adm != ''
    ";

    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

    while ($data = mysql_fetch_array($result))
    {
        $query = "
            UPDATE ".$table." 
            SET 
                app_password = '".encrypt($data['app_password'])."'
                , app_password_adm = '".encrypt($data['app_password_adm'])."'
            WHERE ".$primaryKey." = ".$data[$primaryKey]
        ;

        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    }
}

//-------------------------------------------------
// t16_procedure
//-------------------------------------------------
if ($encrypteT16) {
    $table = 't16_procedure';
    $primaryKey = 'id_procedure';
    $column = 'description';

    $query = "SELECT ".$primaryKey.", ".$column." FROM ".$table." WHERE ".$column." != ''";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

    while ($data = mysql_fetch_array($result))
    {
        $query = "UPDATE ".$table." SET ".$column." = '".encrypt($data[$column])."' WHERE ".$primaryKey." = ".$data[$primaryKey];
        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    }
}

//-------------------------------------------------
// t98_intervenant
//-------------------------------------------------
if ($encrypteT98) {
    $table = 't98_intervenant';
    $primaryKey = 'id_intervenant';
    $column = 'password';

    $query = "SELECT ".$primaryKey.", ".$column." FROM ".$table." WHERE ".$column." != ''";
    $result = mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);

    while ($data = mysql_fetch_array($result))
    {
        $query = "UPDATE ".$table." SET ".$column." = '".encrypt($data[$column])."' WHERE ".$primaryKey." = ".$data[$primaryKey];
        mysql_query($query) or ERROR(mysql_error()."<br><br>".$query);
    }
}